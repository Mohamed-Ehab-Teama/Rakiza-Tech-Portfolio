<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RequireTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Support\Alerts;
use App\Support\Locales;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // The dashboard: every URL starts with /admin and every route name with "admin."
            Route::middleware('web')
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Not signed in → the dashboard login page; already signed in → the dashboard.
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));

        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'two-factor' => RequireTwoFactor::class,
            'locale' => SetLocale::class,
        ]);

        // Browser security headers on every response (including error pages).
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Email the owner about server errors on the live site (config/alerts.php).
        // The error is still written to the log as usual.
        $exceptions->report(fn (Throwable $e) => Alerts::exception($e));

        // Error pages under /ar/… (even for addresses that match no route) are in Arabic.
        $exceptions->render(function (Throwable $e, Request $request) {
            // Error pages follow the URL: /ar/… in Arabic, anything else in
            // the default language (never a language left from an earlier request).
            $first = $request->segment(1);
            app()->setLocale(Locales::supports($first) ? $first : Locales::default());

            return null;   // carry on with the normal error page
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
