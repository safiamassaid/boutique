<?php

namespace App\Support;

/**
 * Langues du site public. Le français est la langue de base : tout ce qui est
 * saisi dans le tableau de bord l'est d'abord en français, les autres langues
 * sont des traductions facultatives (sinon, le texte français est affiché).
 */
class Locales
{
    public const BASE = 'fr';

    /** Nom de chaque langue, écrit dans cette langue (sélecteur du site). */
    public const NAMES = ['fr' => 'Français', 'en' => 'English', 'ar' => 'العربية'];

    /** Nom de chaque langue en français (tableau de bord). */
    public const ADMIN_NAMES = ['fr' => 'Français', 'en' => 'Anglais', 'ar' => 'Arabe'];

    public const SHORT = ['fr' => 'FR', 'en' => 'EN', 'ar' => 'عربي'];

    public const RTL = ['ar'];

    /** Langues proposées aux visiteurs (Paramètres → Langues). */
    public static function enabled(): array
    {
        return array_values(array_filter(
            array_keys(self::NAMES),
            fn ($l) => $l === self::BASE || setting('enable_'.$l, '1') === '1'
        ));
    }

    /** Langues activées en plus du français : celles pour lesquelles on saisit des traductions. */
    public static function extra(): array
    {
        return array_values(array_diff(self::enabled(), [self::BASE]));
    }

    public static function isRtl(?string $locale = null): bool
    {
        return in_array($locale ?? app()->getLocale(), self::RTL, true);
    }

    public static function dir(?string $locale = null): string
    {
        return self::isRtl($locale) ? 'rtl' : 'ltr';
    }
}
