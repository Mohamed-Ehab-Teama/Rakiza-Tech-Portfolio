<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website pages  (loaded by routes/web.php once per language)
|--------------------------------------------------------------------------
| English: /, /projects…            names home, projects.index…
| Arabic:  /ar, /ar/projects…       names ar.home, ar.projects.index…
| Link to a page in the current language with localized_route('projects.index').
*/

Route::get('/', HomeController::class)->name('home');

Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projects/{project:slug}', [ProjectController::class, 'show'])->name('projects.show');

// Privacy policy — its text is edited in Dashboard → Settings → Privacy policy.
Route::view('/privacy', 'pages.privacy')->name('privacy');

// Contact form — "throttle:contact" is the limit defined in AppServiceProvider.
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:contact')
    ->name('contact.store');
