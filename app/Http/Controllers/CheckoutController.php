<?php

namespace App\Http\Controllers;

use App\Exceptions\OutOfStock;
use App\Models\DeliveryOffice;
use App\Models\Order;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function create()
    {
        $lines = Cart::lines();
        if ($lines->isEmpty()) {
            return redirect()->route('cart');
        }

        if ($message = Cart::adjustedMessage($lines)) {
            return redirect()->route('cart')->with('cart_error', $message);
        }
        $summary = Cart::summary($lines);
        if ($summary['has_unavailable']) {
            return redirect()->route('cart')->with('cart_error', __('Certains articles ne sont plus en stock : retirez-les pour continuer.'));
        }

        $offices = DeliveryOffice::enabled() ? DeliveryOffice::active()->ordered()->get() : collect();

        return view('site.checkout', [
            'lines' => $lines,
            'summary' => $summary,
            'modes' => $this->modes($offices),
            'offices' => $offices,
            // Livraison et total pour chaque bureau, affichés dès que le client le choisit
            'quotes' => $offices->mapWithKeys(fn (DeliveryOffice $o) => [$o->id => $this->quote(Cart::summary($lines, 'office', $o))]),
            'homeQuote' => $this->quote($summary),
        ]);
    }

    public function store(Request $request)
    {
        // Champ piège anti-robots : invisible pour les humains.
        if ($request->filled('website')) {
            return redirect()->route('home');
        }

        $lines = Cart::lines();
        if ($lines->isEmpty()) {
            return redirect()->route('cart')->with('cart_error', __('Votre panier est vide.'));
        }
        // Le stock a baissé depuis l'ajout au panier : le client voit la nouvelle quantité avant de valider
        if ($message = Cart::adjustedMessage($lines)) {
            return redirect()->route('cart')->with('cart_error', $message);
        }
        if (Cart::summary($lines)['has_unavailable']) {
            return redirect()->route('cart')->with('cart_error', __('Certains articles ne sont plus en stock : retirez-les pour continuer.'));
        }

        $offices = DeliveryOffice::enabled() ? DeliveryOffice::active()->get() : collect();
        $modes = $this->modes($offices);
        $nin = setting('checkout_nin', 'required');
        $daira = setting('checkout_daira', 'required');
        // Numéro d'identification nationale : 18 chiffres (espaces et tirets acceptés à la saisie)
        $request->merge([
            'national_id' => preg_replace('/\D+/', '', (string) $request->input('national_id')) ?: null,
            'delivery_mode' => $request->input('delivery_mode', $modes[0]),
        ]);
        $home = $request->input('delivery_mode') === 'home';

        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'phone' => ['required', 'string', 'max:40', 'regex:/^\+?[0-9][0-9 .()\-]{7,}$/'],
            'national_id' => $nin === 'hidden' ? ['exclude'] : [$nin === 'required' ? 'required' : 'nullable', 'digits:18'],
            'email' => 'nullable|email|max:150',
            'delivery_mode' => ['required', Rule::in($modes)],
            'city' => ['required', 'string', 'max:120', Rule::in(wilayas())],
            'daira' => $daira === 'hidden' ? ['exclude'] : [$daira === 'required' && $home ? 'required' : 'nullable', 'string', 'max:120'],
            'office_id' => $home ? ['exclude'] : ['required', Rule::in($offices->pluck('id')->all())],
            'address' => $home ? 'required|string|max:500' : 'nullable|string|max:500',
            'note' => 'nullable|string|max:2000',
        ], [
            'customer_name.required' => __('Indiquez votre nom.'),
            'phone.required' => __('Indiquez votre numéro de téléphone pour que nous puissions confirmer la commande.'),
            'phone.regex' => __('Le numéro de téléphone ne semble pas valide.'),
            'national_id.required' => __('Indiquez votre numéro d\'identification nationale (NIN).'),
            'national_id.digits' => __('Le numéro d\'identification nationale doit contenir 18 chiffres.'),
            'email.email' => __('L\'adresse e-mail ne semble pas valide.'),
            'city.required' => __('Choisissez votre wilaya.'),
            'city.in' => __('Choisissez votre wilaya dans la liste.'),
            'daira.required' => __('Indiquez votre daïra.'),
            'office_id.required' => __('Choisissez le bureau de livraison où retirer votre colis.'),
            'office_id.in' => __('Choisissez le bureau de livraison où retirer votre colis.'),
            'address.required' => __('Indiquez l\'adresse de livraison.'),
            '*.max' => __('Ce champ est trop long.'),
        ]);

        $office = null;
        if (! $home) {
            $office = $offices->firstWhere('id', (int) $data['office_id']);
            if ($office->wilaya !== $this->wilayaCode($data['city'])) {
                return back()->withInput()->withErrors(['office_id' => __('Choisissez un bureau de livraison de votre wilaya.')]);
            }
            $data['delivery_office'] = $office->snapshot();
            $data['address'] = $office->snapshot();
        }
        unset($data['office_id']);
        $summary = Cart::summary($lines, $data['delivery_mode'], $office);

        // Retire les articles du stock en même temps que la commande est créée :
        // si un autre client a pris les derniers exemplaires entre-temps, rien n'est enregistré.
        try {
            $order = $this->placeOrder($data, $lines, $summary);
        } catch (OutOfStock $e) {
            $product = Product::find($e->productId);
            $left = max(0, (int) $product?->stock);
            if ($left > 0) {
                Cart::set($e->productId, $left);
            }

            return redirect()->route('cart')->with('cart_error', __('Désolé, le stock de « :name » vient de changer : il en reste :count. Votre panier a été mis à jour.', [
                'name' => $product?->tr('name') ?? '', 'count' => $left,
            ]));
        }

        Cart::clear();
        // Gardé en session : le client peut recharger la page de confirmation.
        session(['last_order_id' => $order->id]);

        return redirect()->route('checkout.done');
    }

    public function done()
    {
        $order = Order::with('items.product')->find(session('last_order_id'));
        if (! $order) {
            return redirect()->route('home');
        }

        return view('site.order-done', compact('order'));
    }

    private function placeOrder(array $data, Collection $lines, array $summary): Order
    {
        return DB::transaction(function () use ($data, $lines, $summary) {
            foreach ($lines as $line) {
                if (! Product::takeStock($line->product->id, $line->qty)) {
                    throw new OutOfStock($line->product->id);
                }
            }

            $order = Order::create($data + [
                'subtotal' => $summary['subtotal'],
                'delivery_fee' => $summary['delivery'],
                'total' => $summary['total'],
                'status' => 'new',
                'locale' => app()->getLocale(),
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line->product->id,
                    'product_name' => $line->product->name, // nom français, pour le tableau de bord
                    'unit_price' => $line->product->price,
                    'quantity' => $line->qty,
                    'total' => $line->total,
                ]);
            }

            return $order;
        });
    }

    /** Modes de livraison proposés : « home » (à domicile) et/ou « office » (bureau / stop desk). */
    private function modes(Collection $offices): array
    {
        $modes = [];
        if (setting('delivery_home', '1') === '1' || $offices->isEmpty()) {
            $modes[] = 'home';
        }
        if ($offices->isNotEmpty()) {
            $modes[] = 'office';
        }

        return $modes;
    }

    /** Livraison et total déjà mis en forme, pour la page de commande. */
    private function quote(array $summary): array
    {
        return [
            'delivery' => $summary['delivery'] === null ? __('À confirmer')
                : ($summary['delivery'] > 0 ? price($summary['delivery']) : ($summary['delivery_included'] ? __('Incluse') : __('Offerte'))),
            'amount' => $summary['delivery'],
            'total' => price($summary['total']),
        ];
    }

    /** « 16 - Alger » → 16 */
    private function wilayaCode(string $city): int
    {
        return (int) substr($city, 0, 2);
    }
}
