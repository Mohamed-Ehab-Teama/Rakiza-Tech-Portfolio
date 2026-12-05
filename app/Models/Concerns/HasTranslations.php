<?php

namespace App\Models\Concerns;

use App\Support\Locales;

/**
 * Texts in more than one language.
 *
 * A model lists its translatable columns:
 *
 *     protected array $translatable = ['title', 'summary'];
 *
 * and the table has a twin column per extra language (title_ar, summary_ar,
 * see config/locales.php). On the Arabic site $project->title returns
 * title_ar — or the English title when title_ar is empty. Everywhere else
 * (the dashboard, emails, the English site) it is the English title.
 *
 * The twin columns are fillable automatically.
 */
trait HasTranslations
{
    public function getAttribute($key)
    {
        $value = parent::getAttribute($key);

        if (! is_string($key) || ! in_array($key, $this->translatable, true)) {
            return $value;
        }

        $locale = app()->getLocale();
        if ($locale === Locales::default() || ! Locales::supports($locale)) {
            return $value;
        }

        $twin = parent::getAttribute($key.'_'.$locale);

        return filled($twin) ? $twin : $value;
    }

    /** The text of $key in $locale exactly as saved (no fallback), e.g. for the dashboard. */
    public function translation(string $key, string $locale): mixed
    {
        return $locale === Locales::default()
            ? parent::getAttribute($key)
            : parent::getAttribute($key.'_'.$locale);
    }

    /** The columns this model translates (title, summary…). */
    public function translatableAttributes(): array
    {
        return $this->translatable;
    }

    public function getFillable()
    {
        $twins = [];
        foreach ($this->translatable as $column) {
            foreach (array_keys(Locales::translations()) as $locale) {
                $twins[] = $column.'_'.$locale;
            }
        }

        return array_values(array_unique(array_merge(parent::getFillable(), $twins)));
    }
}
