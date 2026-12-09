<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function show()
    {
        $lines = Cart::lines();
        if ($message = Cart::adjustedMessage($lines)) {
            session()->now('cart_error', $message);
        }

        return view('site.cart', ['lines' => $lines, 'summary' => Cart::summary($lines)]);
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer',
            'quantity' => 'nullable|integer|min:1|max:'.Cart::MAX_QTY,
        ]);

        $product = Product::visible()->find($data['product_id']);
        if (! $product || ! $product->available) {
            return $this->reply($request, __('Ce produit n\'est pas disponible pour le moment.'), false);
        }

        // Stock limité : on n'ajoute jamais plus que ce qui reste
        $wanted = Cart::quantity($product->id) + (int) ($data['quantity'] ?? 1);
        if (Cart::quantity($product->id) >= $product->max_quantity) {
            return $this->reply($request, __('Il ne reste que :count article(s) en stock pour « :name », déjà dans votre panier.', [
                'count' => $product->max_quantity, 'name' => $product->tr('name'),
            ]), false);
        }
        $inCart = Cart::add($product, (int) ($data['quantity'] ?? 1));
        if ($inCart < $wanted) {
            return $this->reply($request, __('Quantité ajustée au stock disponible (:count) pour « :name ».', [
                'count' => $inCart, 'name' => $product->tr('name'),
            ]), true, $this->added($product, $inCart) + ['adjusted' => true]);
        }

        return $this->reply($request, __('« :name » a été ajouté au panier.', ['name' => $product->tr('name')]), true, $this->added($product, $inCart));
    }

    /** Détails affichés dans la fenêtre « Ajouté à votre panier ». */
    private function added(Product $product, int $qty): array
    {
        $showPrices = setting('show_prices') === '1';
        $count = Cart::count();
        $summary = Cart::summary(Cart::lines());

        return [
            'item' => [
                'name' => $product->tr('name'),
                'image' => $product->image ? thumb($product->image) : null, // miniature : la fenêtre s'ouvre plus vite
                'initial' => mb_strtoupper(mb_substr((string) $product->tr('name'), 0, 1)),
                'qty' => __('Quantité dans le panier : :qty', ['qty' => $qty]),
                'price' => $showPrices && $product->price !== null ? price($product->price) : null,
                'shipping' => $product->delivery_included ? __('Livraison incluse') : null,
            ],
            'count_label' => trans_choice('{1} :count article dans votre panier|[2,*] :count articles dans votre panier', $count, ['count' => $count]),
            'subtotal' => $showPrices && $summary['subtotal'] > 0 ? price($summary['subtotal']) : null,
        ];
    }

    public function update(Request $request, int $product)
    {
        $data = $request->validate(['quantity' => 'required|integer|min:0|max:'.Cart::MAX_QTY]);
        $kept = Cart::set($product, (int) $data['quantity']);

        if ($kept > 0 && $kept < (int) $data['quantity'] && ($p = Product::find($product))) {
            return redirect()->route('cart')->with('cart_error', __('Quantité ajustée au stock disponible (:count) pour « :name ».', [
                'count' => $kept, 'name' => $p->tr('name'),
            ]));
        }

        return redirect()->route('cart');
    }

    public function remove(int $product)
    {
        Cart::remove($product);

        return redirect()->route('cart')->with('cart_success', __('Article retiré du panier.'));
    }

    public function clear()
    {
        Cart::clear();

        return redirect()->route('cart');
    }

    /** Réponse JSON pour l'ajout sans rechargement, sinon retour à la page précédente. */
    private function reply(Request $request, string $message, bool $ok = true, array $extra = [])
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'count' => Cart::count()] + $extra, $ok ? 200 : 422);
        }

        return back()->with($ok ? 'cart_success' : 'cart_error', $message);
    }
}
