<?php

/*
|--------------------------------------------------------------------------
| Global helper functions (loaded by composer.json → autoload.files)
|--------------------------------------------------------------------------
*/

use App\Support\Settings;
use Illuminate\Support\Str;

if (! function_exists('setting')) {
    /**
     * A site setting from Dashboard → Settings, e.g. setting('contact_email').
     * Returns the default from config/settings.php until it is changed.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return app(Settings::class)->get($key, $default);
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
