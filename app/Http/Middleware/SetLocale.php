<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Switches the language of a public page: "locale:ar" on the /ar/… routes
 * (routes/web.php). Texts then come from lang/ar.json (__('…')), the Arabic
 * settings and the Arabic columns of the content (Concerns\HasTranslations).
 */
class SetLocale
{
    public function handle(Request $request, Closure $next, ?string $locale = null): Response
    {
        app()->setLocale(Locales::supports($locale) ? $locale : Locales::default());

        return $next($request);
    }
}
