<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    private static ?array $defaults = null;

    private static ?array $i18nDefaults = null;

    /** Valeurs par défaut (en français) de config/shop.php. */
    public static function defaults(): array
    {
        if (static::$defaults === null) {
            static::$defaults = [];
            foreach (config('shop.settings', []) as $group) {
                foreach ($group['fields'] as $key => $field) {
                    static::$defaults[$key] = $field['default'] ?? null;
                }
            }
        }

        return static::$defaults;
    }

    /** Réglages traduisibles et leurs traductions d'origine : [clé => ['en' => …, 'ar' => …]]. */
    public static function i18nDefaults(): array
    {
        if (static::$i18nDefaults === null) {
            static::$i18nDefaults = [];
            foreach (config('shop.settings', []) as $group) {
                foreach ($group['fields'] as $key => $field) {
                    if (isset($field['i18n'])) {
                        static::$i18nDefaults[$key] = $field['i18n'];
                    }
                }
            }
        }

        return static::$i18nDefaults;
    }

    /**
     * Toutes les valeurs (base + valeurs par défaut de config/shop.php).
     * Les traductions saisies sont rangées sous « cle_en », « cle_ar »…
     */
    public static function allValues(): array
    {
        try {
            $stored = Cache::rememberForever('shop.settings', function () {
                return Schema::hasTable('settings')
                    ? static::query()->pluck('value', 'key')->all()
                    : [];
            });
        } catch (\Throwable $e) {
            $stored = [];
        }

        return array_merge(static::defaults(), $stored);
    }

    /**
     * Texte d'un réglage dans une autre langue que le français, ou null pour afficher le français.
     * - traduction saisie dans le tableau de bord → elle est utilisée ;
     * - sinon, si le texte français est encore celui d'origine → traduction d'origine ;
     * - sinon (texte français personnalisé, pas encore traduit) → null.
     */
    public static function translation(string $key, string $locale, array $values): ?string
    {
        $stored = $values[$key.'_'.$locale] ?? null;
        if ($stored !== null && $stored !== '') {
            return $stored;
        }

        $default = static::i18nDefaults()[$key][$locale] ?? null;
        $normalize = fn ($v) => str_replace("\r\n", "\n", (string) $v);
        $untouched = $normalize($values[$key] ?? null) === $normalize(static::defaults()[$key] ?? null);

        return ($untouched && $default !== null && $default !== '') ? $default : null;
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function flush(): void
    {
        Cache::forget('shop.settings');
        app()->forgetInstance('shop.settings');
    }
}
