<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\RichText;
use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $low = Product::lowStockThreshold();
        $products = Product::with('category')
            ->withSum(['orderItems as sold' => fn ($q) => $q->whereHas('order', fn ($o) => $o->where('status', '!=', 'cancelled'))], 'quantity')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->q.'%'))
            ->when($request->filled('categorie'), fn ($q) => $q->where('category_id', $request->categorie))
            ->when($request->query('stock') === 'epuise', fn ($q) => $q->where(fn ($w) => $w->soldOut()->orWhere('in_stock', false)))
            ->when($request->query('stock') === 'faible', fn ($q) => $q->whereNotNull('stock')->whereBetween('stock', [1, max(1, $low)]))
            ->when($request->query('stock') === 'suivi', fn ($q) => $q->whereNotNull('stock'))
            ->ordered()
            ->paginate(20)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::ordered()->get(),
        ]);
    }

    public function create()
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'in_stock' => true, 'views' => 20]),
            'categories' => Category::ordered()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $product = Product::create($this->data($request, new Product));

        return redirect()->route('admin.products.index')->with('success', "Produit « {$product->name} » ajouté.");
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::ordered()->get(),
            // Exemplaires vendus (commandes non annulées)
            'sold' => (int) $product->orderItems()->whereHas('order', fn ($o) => $o->where('status', '!=', 'cancelled'))->sum('quantity'),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->data($request, $product));

        return redirect()->route('admin.products.index')->with('success', 'Produit mis à jour.');
    }

    public function destroy(Product $product)
    {
        foreach ($product->images as $img) {
            Upload::delete($img);
        }
        $product->delete();

        return back()->with('success', 'Produit supprimé.');
    }

    /** Modifie rapidement le stock disponible depuis la liste ou l'accueil du tableau de bord. */
    public function stock(Request $request, Product $product)
    {
        $data = $request->validate(['stock' => 'nullable|integer|min:0|max:999999'], [], ['stock' => 'stock']);
        $stock = isset($data['stock']) ? (int) $data['stock'] : null;
        $product->update(['stock' => $stock]);

        $message = match (true) {
            $stock === null => "« {$product->name} » : stock non suivi.",
            $stock === 0 => "« {$product->name} » est épuisé : il n'apparaît plus sur le site.",
            default => "« {$product->name} » : {$stock} disponible".($stock > 1 ? 's' : '').'.',
        };

        return back()->with('success', $message);
    }

    /** Active / désactive rapidement un interrupteur depuis la liste. */
    public function toggle(Product $product, string $field)
    {
        abort_unless(in_array($field, ['is_active', 'is_featured', 'in_stock']), 404);
        $product->update([$field => ! $product->$field]);

        return back()->with('success', 'Modification enregistrée.');
    }

    private function data(Request $request, Product $product): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:190',
            'category_id' => 'nullable|exists:categories,id',
            'short_description' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:20000',
            'price' => 'nullable|numeric|min:0|max:9999999999',
            'old_price' => 'nullable|numeric|min:0|max:9999999999',
            'position' => 'nullable|integer|min:0',
            'stock' => 'nullable|integer|min:0|max:999999',
            'delivery_fee' => 'nullable|numeric|min:0|max:9999999',
            'views' => 'nullable|integer|min:0|max:99999999',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
            'gallery_new' => 'nullable|array|max:10',
            'gallery_new.*' => 'image|mimes:jpg,jpeg,png,webp,gif|max:5120',
            'gallery_remove' => 'nullable|array',
            'translations' => 'nullable|array',
            'translations.*.name' => 'nullable|string|max:190',
            'translations.*.short_description' => 'nullable|string|max:500',
            'translations.*.description' => 'nullable|string|max:20000',
        ], [], [
            'name' => 'nom', 'price' => 'prix', 'old_price' => 'ancien prix', 'stock' => 'stock disponible',
            'delivery_fee' => 'frais de livraison', 'views' => 'nombre de vues',
            'gallery_new.*' => 'image de la galerie',
            'translations.*.name' => 'nom traduit', 'translations.*.short_description' => 'résumé traduit',
            'translations.*.description' => 'description traduite',
        ]);

        // Description mise en forme : seules les balises de mise en forme sont gardées
        $data['description'] = RichText::clean($data['description'] ?? null);
        foreach ($data['translations'] ?? [] as $locale => $fields) {
            if (is_array($fields) && array_key_exists('description', $fields)) {
                $data['translations'][$locale]['description'] = RichText::clean($fields['description']);
            }
        }

        $out = collect($data)->only(['name', 'category_id', 'short_description', 'description', 'price', 'old_price'])->all();
        $out['translations'] = $product->mergeTranslations($data['translations'] ?? []);
        $out['position'] = $data['position'] ?? 0;
        $out['stock'] = isset($data['stock']) ? (int) $data['stock'] : null;
        $out['delivery_fee'] = $data['delivery_fee'] ?? null;
        $out['delivery_included'] = $request->boolean('delivery_included');
        if (isset($data['views'])) {
            $out['views'] = (int) $data['views'];
        }
        $out['slug'] = $this->slug($data['name'], $product->id);
        foreach (['is_active', 'is_featured', 'in_stock'] as $flag) {
            $out[$flag] = $request->boolean($flag);
        }

        // Image principale
        if ($request->boolean('image_remove')) {
            Upload::delete($product->image);
            $out['image'] = null;
        }
        if ($request->hasFile('image')) {
            Upload::delete($product->image);
            $out['image'] = Upload::store($request->file('image'), 'products');
        }

        // Galerie
        $gallery = $product->gallery ?? [];
        $remove = $data['gallery_remove'] ?? [];
        foreach ($remove as $path) {
            if (in_array($path, $gallery, true)) {
                Upload::delete($path);
            }
        }
        $gallery = array_values(array_diff($gallery, $remove));
        foreach ($request->file('gallery_new', []) as $file) {
            $gallery[] = Upload::store($file, 'products');
        }
        $out['gallery'] = $gallery;

        return $out;
    }

    private function slug(string $name, ?int $ignore): string
    {
        $base = Str::slug($name) ?: 'produit';
        $slug = $base;
        $i = 2;
        while (Product::where('slug', $slug)->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
