<?php

use App\Http\Controllers\SeoController;
use App\Support\Locales;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
| The pages themselves are in routes/site.php. They are loaded once per
| language of config/locales.php: the main language without a prefix
| (/projects), every other one under its code (/ar/projects, names "ar.…").
| The "locale" middleware (SetLocale) switches the language for the request.
*/
foreach (array_keys(Locales::all()) as $locale) {
    $group = Route::middleware("locale:{$locale}");
    if ($locale !== Locales::default()) {
        $group->prefix($locale)->name("{$locale}.");
    }
    $group->group(base_path('routes/site.php'));
}

// For search engines (one sitemap lists every language).
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
