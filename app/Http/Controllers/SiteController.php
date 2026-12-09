<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Message;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SiteController extends Controller
{
    public function home()
    {
        return view('site.home', [
            'categories' => Category::active()->ordered()->withCount(['products' => fn ($q) => $q->active()])->get(),
            'featured' => Product::visible()->where('is_featured', true)->ordered()->with('category')->take(8)->get(),
        ]);
    }

    public function products(Request $request)
    {
        $categories = Category::active()->ordered()->get();
        $current = $request->filled('categorie')
            ? $categories->firstWhere('slug', $request->string('categorie')->toString())
            : null;

        $products = Product::visible()->with('category')
            ->when($current, fn ($q) => $q->where('category_id', $current->id))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q')->trim()->toString().'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('short_description', 'like', $term)
                    ->orWhere('translations', 'like', $term)); // noms traduits (anglais, arabe)
            })
            ->ordered()
            ->paginate(12)
            ->withQueryString();

        return view('site.products', compact('categories', 'current', 'products'));
    }

    public function product(string $slug)
    {
        $product = Product::visible()->where('slug', $slug)->with('category')->firstOrFail();

        // Compteur de vues : une seule fois par visiteur (session), sans toucher à la date de modification
        $seen = session('viewed_products', []);
        if (! in_array($product->id, $seen, true)) {
            DB::table('products')->where('id', $product->id)->increment('views');
            $product->views++;
            session(['viewed_products' => array_slice([...$seen, $product->id], -200)]);
        }
        $related = Product::visible()->where('id', '!=', $product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->with('category') // la carte affiche la catégorie : une seule requête au lieu d'une par produit
            ->ordered()->take(4)->get();

        return view('site.product', compact('product', 'related'));
    }

    /** Page « À propos » : tous les textes et images viennent de Paramètres → Page « À propos ». */
    public function about()
    {
        abort_unless(setting('about_page', '1') === '1', 404);

        return view('site.about', [
            'faq' => setting('about_page_faq', '1') === '1' ? faq_items() : [],
        ]);
    }

    public function contact(Request $request)
    {
        $product = $request->filled('produit')
            ? Product::active()->where('slug', $request->string('produit')->toString())->first()
            : null;

        return view('site.contact', compact('product'));
    }

    public function sendContact(Request $request)
    {
        abort_unless(setting('contact_form_enabled', '1') === '1', 404);

        // Champ piège anti-robots : invisible pour les humains.
        if ($request->filled('website')) {
            return back()->with('success', __('Merci, votre message a bien été envoyé.'));
        }

        $subjects = config('shop.contact_subjects', []);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => ['required', 'string', 'max:40', 'regex:/^\+?[0-9][0-9 .()\-]{7,}$/'],
            'city' => 'nullable|string|max:120',
            'subject' => ['nullable', Rule::in(array_keys($subjects))],
            'body' => 'required|string|max:5000',
            'product_id' => 'nullable|exists:products,id',
        ], [
            'phone.required' => __('Indiquez votre numéro de téléphone pour que nous puissions vous répondre.'),
            'phone.regex' => __('Le numéro de téléphone ne semble pas valide.'),
        ]);

        // Le sujet est enregistré en français, pour le tableau de bord
        $subject = $subjects[$data['subject'] ?? ''] ?? null;
        $product = isset($data['product_id']) ? Product::find($data['product_id']) : null;

        // « Envoyer via WhatsApp » : le message est ouvert dans WhatsApp, déjà rédigé
        if ($request->input('via') === 'whatsapp' && ($link = whatsapp_link($this->whatsappText($data, $subject, $product)))) {
            return redirect()->away($link);
        }

        Message::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'city' => $data['city'] ?? null,
            'subject' => $subject,
            'body' => $data['body'],
            'product_id' => $product?->id,
        ]);

        return redirect()->route('contact')->with('success', __('Merci ! Votre message a bien été envoyé, nous vous répondrons rapidement.'));
    }

    /** Message du formulaire de contact, rédigé pour WhatsApp dans la langue du visiteur. */
    private function whatsappText(array $data, ?string $subject, ?Product $product): string
    {
        $lines = [__('Bonjour, je m\'appelle :name.', ['name' => $data['name']])];
        if ($subject) {
            $lines[] = __('Sujet : :subject', ['subject' => __($subject)]);
        }
        if ($product) {
            $lines[] = __('Produit : :product', ['product' => $product->tr('name')]);
        }
        if (filled($data['city'] ?? null)) {
            $lines[] = __('Wilaya : :city', ['city' => $data['city']]);
        }

        return implode("\n", $lines)."\n\n".$data['body'];
    }
}
