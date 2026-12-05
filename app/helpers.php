<?php

/*
|--------------------------------------------------------------------------
| Global helper functions (loaded by composer.json → autoload.files)
|--------------------------------------------------------------------------
*/

use App\Support\Locales;
use App\Support\Settings;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

if (! function_exists('setting')) {
    /**
     * A site setting from Dashboard → Settings, e.g. setting('contact_email').
     * Returns the default from config/settings.php until it is changed.
     * On the Arabic site, translatable settings return their Arabic text
     * (when filled in); pass $translated = false for the main text.
     */
    function setting(string $key, mixed $default = null, bool $translated = true): mixed
    {
        return app(Settings::class)->get($key, $default, $translated);
    }
}

if (! function_exists('social_links')) {
    /**
     * The social profiles filled in under Dashboard → Settings → Contact & social.
     *
     * @return array<int, array{key: string, label: string, url: string}>
     */
    function social_links(): array
    {
        $networks = [
            'github' => 'GitHub',
            'linkedin' => 'LinkedIn',
            'x' => 'X',
            'facebook' => 'Facebook',
            'instagram' => 'Instagram',
        ];

        $links = [];
        foreach ($networks as $key => $label) {
            $url = trim((string) setting($key.'_url'));
            if ($url !== '') {
                $links[] = ['key' => $key, 'label' => $label, 'url' => $url];
            }
        }

        return $links;
    }
}

if (! function_exists('whatsapp_url')) {
    /**
     * A "click to chat" link for the WhatsApp number in Settings → Contact & social,
     * e.g. https://wa.me/201090166589?text=Hello… — or null when no number is set.
     * wa.me wants the number with its country code, digits only.
     */
    function whatsapp_url(?string $text = null): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) setting('whatsapp_number'));
        if (strlen($digits) < 8) {
            return null;
        }

        $text ??= (string) setting('whatsapp_text');

        return 'https://wa.me/'.$digits.($text !== '' ? '?text='.rawurlencode($text) : '');
    }
}

if (! function_exists('safe_markdown')) {
    /**
     * Markdown → HTML for text typed in the dashboard. Raw HTML is removed and
     * unsafe links (javascript:…) are blocked, so it is safe to echo with {!! !!}.
     */
    function safe_markdown(?string $text): string
    {
        return Str::markdown((string) $text, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}

if (! function_exists('localized_route')) {
    /**
     * route() for the public site in the current language (or $locale):
     * localized_route('projects.index') → /projects on the English site,
     * /ar/projects on the Arabic site.
     */
    function localized_route(string $name, mixed $parameters = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $prefix = $locale === Locales::default() || ! Locales::supports($locale) ? '' : $locale.'.';

        return route($prefix.$name, $parameters);
    }
}

if (! function_exists('current_url_in')) {
    /**
     * The page being shown, in another language — for the language switch and
     * the hreflang links. Pages that are not part of the public site (errors,
     * POST results) fall back to that language's home page.
     */
    function current_url_in(string $locale): string
    {
        $route = request()->route();
        $name = $route?->getName();

        if ($name && $route->methods()[0] === 'GET') {
            $base = preg_replace('/^('.implode('|', array_keys(Locales::translations())).')\./', '', $name);
            $prefixed = $locale === Locales::default() ? $base : $locale.'.'.$base;
            if (Route::has($prefixed)) {
                $query = request()->getQueryString();

                return route($prefixed, $route->parameters()).($query ? '?'.$query : '');
            }
        }

        return localized_route('home', [], $locale);
    }
}
