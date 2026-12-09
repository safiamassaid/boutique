<?php

namespace App\Models\Concerns;

use App\Support\Locales;

/**
 * Champs traduisibles : la valeur française est dans la colonne habituelle,
 * les traductions dans la colonne JSON « translations » :
 * {"en": {"name": "…"}, "ar": {"name": "…"}}
 */
trait HasTranslations
{
    /** Valeur dans la langue du visiteur, ou en français si elle n'est pas traduite. */
    public function tr(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        if ($locale !== Locales::BASE) {
            $value = $this->translations[$locale][$field] ?? null;
            if (filled($value)) {
                return $value;
            }
        }

        return $this->getAttribute($field);
    }

    public function hasTranslation(string $locale, string $field = 'name'): bool
    {
        return filled($this->translations[$locale][$field] ?? null);
    }

    /**
     * Fusionne les traductions envoyées par le formulaire du tableau de bord.
     * Les langues désactivées (absentes du formulaire) gardent leurs traductions.
     */
    public function mergeTranslations(array $input): ?array
    {
        $out = $this->translations ?? [];
        foreach (Locales::extra() as $locale) {
            $values = array_filter(
                array_intersect_key($input[$locale] ?? [], array_flip(static::TRANSLATABLE)),
                fn ($v) => filled($v)
            );
            if ($values) {
                $out[$locale] = $values;
            } else {
                unset($out[$locale]);
            }
        }

        return $out ?: null;
    }

    /** Garde les lettres arabes lisibles dans la base (sinon la recherche ne les trouve pas). */
    protected function asJson($value, $flags = 0)
    {
        return parent::asJson($value, $flags | JSON_UNESCAPED_UNICODE);
    }
}
