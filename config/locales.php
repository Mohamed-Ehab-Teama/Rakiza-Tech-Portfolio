<?php

/*
|--------------------------------------------------------------------------
| Website languages
|--------------------------------------------------------------------------
| The public website exists in each of these languages. The FIRST one is the
| default: its pages have no prefix (/projects). Every other language lives
| under its code (/ar/projects). The dashboard stays in English.
|
|   label      the language's name in English (dashboard field labels)
|   native     the language's own name (the language switch on the site)
|   dir        text direction: "ltr" (left to right) or "rtl" (right to left)
|   og_locale  the locale for link previews (Facebook, WhatsApp, LinkedIn…)
|
| Texts in another language than the default are stored next to the English
| ones with the language code added: projects.title → projects.title_ar,
| setting "tagline" → "tagline_ar". When they are empty, the English text is
| shown instead.
*/

return [
    'en' => ['label' => 'English', 'native' => 'English', 'dir' => 'ltr', 'og_locale' => 'en_US'],
    'ar' => ['label' => 'Arabic', 'native' => 'العربية', 'dir' => 'rtl', 'og_locale' => 'ar_AR'],
];
