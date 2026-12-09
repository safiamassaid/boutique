<?php

use App\Models\Setting;
use App\Support\Locales;

if (! function_exists('setting')) {
    /**
     * Lit un paramètre de la boutique (modifiable depuis le tableau de bord).
     * Les textes traduisibles sont renvoyés dans la langue du visiteur.
     */
    function setting(string $key, $default = null)
    {
        if (! app()->bound('shop.settings')) {
            app()->instance('shop.settings', Setting::allValues());
        }
        $values = app('shop.settings');

        $locale = app()->getLocale();
        if ($locale !== Locales::BASE && array_key_exists($key, Setting::i18nDefaults())) {
            $translated = Setting::translation($key, $locale, $values);
            if ($translated !== null) {
                return $translated;
            }
        }

        $v = $values[$key] ?? null;

        return ($v === null || $v === '') ? $default : $v;
    }
}

if (! function_exists('price')) {
    function price($amount): string
    {
        if ($amount === null || $amount === '') {
            return '';
        }
        // Espace insécable : le prix ne se coupe pas en fin de ligne et reste dans le bon ordre en arabe.
        $nbsp = "\u{00A0}";
        $decimals = fmod((float) $amount, 1) ? 2 : 0;
        $n = app()->getLocale() === 'en'
            ? number_format((float) $amount, $decimals, '.', ',')
            : number_format((float) $amount, $decimals, ',', $nbsp);
        $cur = setting('currency', 'DA');

        return setting('currency_position', 'after') === 'before' ? $cur.$nbsp.$n : $n.$nbsp.$cur;
    }
}

if (! function_exists('media')) {
    function media(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return preg_match('#^https?://#', $path) ? $path : asset($path);
    }
}

if (! function_exists('thumb')) {
    /** Miniature légère d'une image envoyée (cartes produits, listes, logo). */
    function thumb(?string $path): ?string
    {
        return \App\Support\Image::url($path, 'sm');
    }
}

if (! function_exists('photo')) {
    /** Image envoyée affichée en grand (fiche produit, bandeaux) : version allégée si l'originale est lourde. */
    function photo(?string $path): ?string
    {
        return \App\Support\Image::url($path, 'lg');
    }
}

if (! function_exists('asset_v')) {
    /**
     * Fichier de public/ (CSS, JS) avec sa date de modification : ?v=…
     * Le navigateur le garde en cache et le recharge tout seul dès que le fichier change.
     */
    function asset_v(string $path): string
    {
        $file = public_path($path);

        return asset($path).(is_file($file) ? '?v='.filemtime($file) : '');
    }
}

if (! function_exists('whatsapp_link')) {
    function whatsapp_link(?string $text = null): ?string
    {
        $num = preg_replace('/\D+/', '', (string) setting('whatsapp'));
        if (! $num) {
            return null;
        }

        return 'https://wa.me/'.$num.($text ? '?text='.rawurlencode($text) : '');
    }
}

if (! function_exists('icon')) {
    /** Icône SVG du site : {{ icon('phone') }} — liste dans app/Support/Icons.php */
    function icon(string $name, int $size = 20, string $class = ''): \Illuminate\Support\HtmlString
    {
        return \App\Support\Icons::render($name, $size, $class);
    }
}

if (! function_exists('rich_text')) {
    /** Description mise en forme (gras, italique, listes…), nettoyée avant affichage. */
    function rich_text(?string $value): \Illuminate\Support\HtmlString
    {
        return \App\Support\RichText::render($value);
    }
}

if (! function_exists('google_fonts_query')) {
    /**
     * Paramètres de l'adresse Google Fonts pour la police des textes et celle des titres.
     * L'italique (utilisé dans les grands titres) n'est demandé que si la police en possède un,
     * sinon Google Fonts refuserait toute la demande.
     */
    function google_fonts_query(string $body, string $head, bool $headItalic = true): string
    {
        $withItalic = ['Playfair Display', 'Lora', 'Poppins', 'Montserrat', 'Lato', 'Plus Jakarta Sans'];

        return collect(array_unique([$body, $head]))->map(function ($font) use ($head, $headItalic, $withItalic) {
            $weights = explode(';', config('shop.font_weights.'.$font, '400;500;600;700'));
            $family = 'family='.str_replace(' ', '+', $font);
            if ($font === $head && $headItalic && in_array($font, $withItalic, true)) {
                $tuples = array_merge(array_map(fn ($w) => '0,'.$w, $weights), array_map(fn ($w) => '1,'.$w, $weights));

                return $family.':ital,wght@'.implode(';', $tuples);
            }

            return $family.':wght@'.implode(';', $weights);
        })->implode('&');
    }
}

if (! function_exists('wilayas')) {
    /** Wilayas au format « 16 - Alger » (en lettres arabes pour un visiteur en arabe). */
    function wilayas(): array
    {
        $names = config(app()->getLocale() === 'ar' ? 'shop.wilayas_ar' : 'shop.wilayas', []);

        return array_map(fn ($name, $i) => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT).' - '.$name, $names, array_keys($names));
    }
}

if (! function_exists('faq_items')) {
    /**
     * Questions fréquentes actives, dans la langue du visiteur : [["q" => question, "a" => réponse], …]
     * (gérées dans le tableau de bord, menu « Questions fréquentes »).
     */
    function faq_items(): array
    {
        return \App\Models\Faq::active()->ordered()->get()
            ->map(fn ($f) => ['q' => $f->tr('question'), 'a' => (string) $f->tr('answer')])
            ->all();
    }
}

if (! function_exists('customer_whatsapp_link')) {
    /** Lien WhatsApp vers le numéro d'un client (0555… est converti en 213555…). */
    function customer_whatsapp_link(?string $phone, ?string $text = null): ?string
    {
        $num = preg_replace('/\D+/', '', (string) $phone);
        if (str_starts_with($num, '00')) {
            $num = substr($num, 2);
        } elseif (str_starts_with($num, '0')) {
            $num = '213'.substr($num, 1);
        }

        return $num ? 'https://wa.me/'.$num.($text ? '?text='.rawurlencode($text) : '') : null;
    }
}

if (! function_exists('map_src')) {
    /** Accepte un lien Google Maps "embed" ou le code <iframe> complet. */
    function map_src(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        if (preg_match('/src=["\']([^"\']+)["\']/i', $value, $m)) {
            $value = html_entity_decode($m[1]);
        }
        $value = trim($value);

        return preg_match('#^https://#', $value) ? $value : null;
    }
}
