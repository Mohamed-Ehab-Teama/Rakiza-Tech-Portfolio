<?php

namespace App\Support;

use Illuminate\Support\Arr;

/**
 * The website's languages (config/locales.php) and the "twin" fields that
 * hold a translation: the Arabic text of a field "title" is "title_ar".
 *
 * Used by the dashboard forms (Admin\ResourceController), the settings
 * (App\Support\Settings), the SetLocale middleware and app/helpers.php.
 */
class Locales
{
    /** @return array<string, array{label: string, native: string, dir: string, og_locale: string}> */
    public static function all(): array
    {
        return config('locales');
    }

    /** The main language ("en"): its pages have no /xx prefix and every text exists in it. */
    public static function default(): string
    {
        return array_key_first(static::all());
    }

    /** The other languages (["ar" => …]): each one gets a twin of every translatable text. */
    public static function translations(): array
    {
        return Arr::except(static::all(), static::default());
    }

    /** Is $locale one of the site's languages? */
    public static function supports(?string $locale): bool
    {
        return $locale !== null && array_key_exists($locale, static::all());
    }

    /**
     * A list of form fields with the twin of every field marked
     * 'translatable' => true inserted right after it:
     *   ['title' => […]]  →  ['title' => […], 'title_ar' => […]]
     *
     * The twin keeps the type, section and width, but is never required
     * (empty = the English text is shown) and is typed in its language's
     * direction. A field can set label_ar / help_ar / default_ar for its twin.
     */
    public static function withTwins(array $fields): array
    {
        $result = [];
        foreach ($fields as $name => $field) {
            $result[$name] = $field;
            if (! ($field['translatable'] ?? false)) {
                continue;
            }
            foreach (static::translations() as $locale => $language) {
                $result[$name.'_'.$locale] = static::twin($field, $locale, $language);
            }
        }

        return $result;
    }

    private static function twin(array $field, string $locale, array $language): array
    {
        // The same rules, but optional: "required" becomes "nullable".
        $rules = array_map(fn ($rule) => $rule === 'required' ? 'nullable' : $rule, $field['rules'] ?? []);
        if (! in_array('nullable', $rules, true)) {
            array_unshift($rules, 'nullable');
        }

        return array_merge(Arr::except($field, ['translatable', 'default', 'help']), [
            'label' => $field['label_'.$locale] ?? $field['label'].' ('.$language['label'].')',
            'rules' => $rules,
            'default' => $field['default_'.$locale] ?? '',
            'help' => $field['help_'.$locale] ?? 'Leave empty to show the English text on the '.$language['label'].' site.',
            'dir' => $language['dir'],
            'lang' => $locale,
        ]);
    }
}
