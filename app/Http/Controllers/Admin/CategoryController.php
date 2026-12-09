<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories.index', [
            'categories' => Category::ordered()->withCount('products')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new Category(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $category = Category::create($this->data($request, new Category));

        return redirect()->route('admin.categories.index')->with('success', "Catégorie « {$category->name} » créée.");
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $category->update($this->data($request, $category));

        return redirect()->route('admin.categories.index')->with('success', 'Catégorie mise à jour.');
    }

    public function destroy(Category $category)
    {
        Upload::delete($category->image);
        $category->delete();

        return back()->with('success', 'Catégorie supprimée. Ses produits sont conservés (sans catégorie).');
    }

    private function data(Request $request, Category $category): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'position' => 'nullable|integer|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
            'translations' => 'nullable|array',
            'translations.*.name' => 'nullable|string|max:150',
            'translations.*.description' => 'nullable|string|max:2000',
        ], [], [
            'name' => 'nom', 'translations.*.name' => 'nom traduit', 'translations.*.description' => 'description traduite',
        ]);
        $data['translations'] = $category->mergeTranslations($data['translations'] ?? []);
        $data['slug'] = $this->slug($data['name'], $category->id);
        $data['is_active'] = $request->boolean('is_active');
        $data['position'] = $data['position'] ?? 0;

        if ($request->boolean('image_remove')) {
            Upload::delete($category->image);
            $data['image'] = null;
        }
        if ($request->hasFile('image')) {
            Upload::delete($category->image);
            $data['image'] = Upload::store($request->file('image'), 'categories');
        } elseif (! $request->boolean('image_remove')) {
            unset($data['image']);
        }

        return $data;
    }

    private function slug(string $name, ?int $ignore): string
    {
        $base = Str::slug($name) ?: 'categorie';
        $slug = $base;
        $i = 2;
        while (Category::where('slug', $slug)->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
