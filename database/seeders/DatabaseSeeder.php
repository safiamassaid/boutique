<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Compte administrateur (modifiable ensuite dans "Mon compte")
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@boutique.dz')],
            ['name' => 'Admin', 'password' => Hash::make(env('ADMIN_PASSWORD', 'ChangezMoi123'))]
        );

        if (Category::exists() || env('SEED_DEMO', true) === false) {
            return;
        }

        // Contenu de démonstration (français, anglais, arabe) : à modifier ou supprimer depuis le tableau de bord
        $pos = 0;
        foreach (self::demo() as $cat) {
            $category = Category::create([
                'name' => $cat['name'],
                'slug' => Str::slug($cat['name']),
                'position' => $pos++,
                'is_active' => true,
                'translations' => ['en' => ['name' => $cat['en']], 'ar' => ['name' => $cat['ar']]],
            ]);
            foreach ($cat['products'] as $i => $p) {
                Product::create([
                    'category_id' => $category->id,
                    'name' => $p['name'][0],
                    'slug' => Str::slug($p['name'][0]),
                    'short_description' => $p['short'][0],
                    'description' => $p['short'][0].self::DESC['fr'],
                    'price' => $p['price'],
                    'old_price' => $p['old'],
                    'is_featured' => $i < 2,
                    'is_active' => true,
                    'in_stock' => true,
                    'translations' => self::productTranslations($p),
                ]);
            }
        }
    }

    public const DESC = [
        'fr' => "\n\nDécrivez ici votre produit en détail : matières, tailles disponibles, couleurs, conseils d'entretien…",
        'en' => "\n\nDescribe your product in detail here: materials, available sizes, colours, care instructions…",
        'ar' => "\n\nصِف منتجك هنا بالتفصيل: الخامات، المقاسات المتوفرة، الألوان، نصائح العناية…",
    ];

    /** Traductions anglais / arabe d'un produit de démonstration. */
    public static function productTranslations(array $p): array
    {
        $out = [];
        foreach (['en' => 1, 'ar' => 2] as $locale => $i) {
            $out[$locale] = [
                'name' => $p['name'][$i],
                'short_description' => $p['short'][$i],
                'description' => $p['short'][$i].self::DESC[$locale],
            ];
        }

        return $out;
    }

    /** Catégories et produits de démonstration : [français, anglais, arabe]. */
    public static function demo(): array
    {
        return [
            ['name' => 'Vêtements', 'en' => 'Clothing', 'ar' => 'ملابس', 'products' => [
                ['name' => ['Robe d\'été fleurie', 'Floral summer dress', 'فستان صيفي مزهر'], 'price' => 4500, 'old' => 5900,
                    'short' => ['Robe légère en coton, idéale pour les beaux jours.', 'Light cotton dress, perfect for sunny days.', 'فستان قطني خفيف، مثالي للأيام المشمسة.']],
                ['name' => ['Chemise en lin', 'Linen shirt', 'قميص من الكتان'], 'price' => 3800, 'old' => null,
                    'short' => ['Coupe droite, lin naturel respirant.', 'Straight cut, breathable natural linen.', 'قصة مستقيمة، كتان طبيعي يسمح بمرور الهواء.']],
                ['name' => ['Veste en jean', 'Denim jacket', 'سترة جينز'], 'price' => 6500, 'old' => null,
                    'short' => ['Le classique indémodable, coupe ajustée.', 'The timeless classic, with a fitted cut.', 'القطعة الكلاسيكية الخالدة، بقصة مضبوطة.']],
            ]],
            ['name' => 'Accessoires', 'en' => 'Accessories', 'ar' => 'إكسسوارات', 'products' => [
                ['name' => ['Sac à main cuir', 'Leather handbag', 'حقيبة يد جلدية'], 'price' => 7900, 'old' => 9500,
                    'short' => ['Cuir véritable, fabrication artisanale.', 'Genuine leather, handcrafted.', 'جلد طبيعي، صناعة يدوية.']],
                ['name' => ['Montre élégante', 'Elegant watch', 'ساعة أنيقة'], 'price' => 5200, 'old' => null,
                    'short' => ['Bracelet acier, mouvement quartz.', 'Steel strap, quartz movement.', 'سوار من الفولاذ، حركة كوارتز.']],
                ['name' => ['Lunettes de soleil', 'Sunglasses', 'نظارات شمسية'], 'price' => 2500, 'old' => null,
                    'short' => ['Protection UV400, monture légère.', 'UV400 protection, lightweight frame.', 'حماية UV400، إطار خفيف.']],
            ]],
            ['name' => 'Maison', 'en' => 'Home', 'ar' => 'المنزل', 'products' => [
                ['name' => ['Bougie parfumée', 'Scented candle', 'شمعة معطرة'], 'price' => 1500, 'old' => null,
                    'short' => ['Cire végétale, senteur fleur d\'oranger.', 'Plant-based wax, orange blossom scent.', 'شمع نباتي، برائحة زهر البرتقال.']],
                ['name' => ['Coussin brodé', 'Embroidered cushion', 'وسادة مطرزة'], 'price' => 2200, 'old' => 2800,
                    'short' => ['Broderie faite main, housse amovible.', 'Hand embroidery, removable cover.', 'تطريز يدوي، غطاء قابل للنزع.']],
            ]],
        ];
    }
}
