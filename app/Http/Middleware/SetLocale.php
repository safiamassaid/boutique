<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Choisit la langue du site public :
 * 1. ?lang=xx dans l'adresse (sélecteur de langue) — mémorisé un an ;
 * 2. sinon la langue déjà choisie par le visiteur ;
 * 3. sinon celle de son téléphone / navigateur (si activé), ou la langue principale.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $enabled = Locales::enabled();
        $locale = $request->query('lang');

        if (is_string($locale) && in_array($locale, $enabled, true)) {
            Cookie::queue('lang', $locale, 60 * 24 * 365);
        } else {
            $locale = $request->cookie('lang');
            if (! is_string($locale) || ! in_array($locale, $enabled, true)) {
                $default = in_array(setting('default_locale'), $enabled, true) ? setting('default_locale') : Locales::BASE;
                $locale = setting('detect_locale', '1') === '1'
                    ? $request->getPreferredLanguage(array_values(array_unique([$default, ...$enabled])))
                    : $default;
            }
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
