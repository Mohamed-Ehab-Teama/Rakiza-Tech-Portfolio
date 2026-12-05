<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Emails the site owner when something goes wrong on the server
 * (a failed backup, an error on the live site).
 *
 * - Goes to ALERT_EMAIL in .env, or else the main email in
 *   Dashboard → Settings → Contact & social.
 * - The same alert is sent at most once per config('alerts.throttle_minutes'),
 *   so a broken page visited 500 times sends one email, not 500.
 * - Sending can never break anything: a mail problem is only logged.
 */
class Alerts
{
    /** Send an alert; returns false when it was skipped (throttled, no address, mail failed). */
    public static function send(string $subject, string $body, ?string $key = null): bool
    {
        // ALERT_EMAIL first: it needs no database, which may be the thing that is broken.
        try {
            $to = config('alerts.email') ?: setting('contact_email');
        } catch (Throwable) {
            $to = null;
        }
        if (! $to) {
            return false;
        }

        // One email per alert per throttle window. Cache::add only stores the
        // key when it does not exist yet, so it is also safe for two requests at once.
        $key = 'alerts:'.sha1($key ?? $subject);
        try {
            if (! Cache::add($key, true, now()->addMinutes(max(1, (int) config('alerts.throttle_minutes'))))) {
                return false;
            }
        } catch (Throwable) {
            // The cache lives in the database, which may be what is broken: send anyway.
        }

        try {
            Mail::raw($body, function ($message) use ($to, $subject) {
                $message->to($to)->subject('['.config('app.name').'] '.$subject);
            });

            return true;
        } catch (Throwable $e) {
            Log::warning('Alert email failed: '.$e->getMessage());

            return false;
        }
    }

    /**
     * An error the site reported (a "500" page, a failed command). Called for
     * every reported exception from bootstrap/app.php; only emails when
     * config('alerts.errors') is on. Errors Laravel does not report (404s,
     * form validation, expired pages…) never get here.
     * The same error (class + file + line) is emailed once per window.
     */
    public static function exception(Throwable $e): void
    {
        if (! config('alerts.errors')) {
            return;
        }

        try {
            // (Tests also run "in the console", but send real requests.)
            $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();
            $where = $request ? $request->method().' '.$request->fullUrl() : 'command line / scheduler';
            $user = $request?->user()?->email ?? 'a visitor';
        } catch (Throwable) {
            [$where, $user] = ['unknown', 'unknown'];
        }

        $body = implode("\n", [
            'The website had an error. Details are also in storage/logs.',
            '',
            'Error:   '.class_basename($e).': '.$e->getMessage(),
            'Where:   '.$where,
            'Who:     '.$user,
            'File:    '.$e->getFile().':'.$e->getLine(),
            'Time:    '.now()->toDateTimeString(),
            '',
            'The same error is emailed at most once every '.config('alerts.throttle_minutes').' minutes.',
        ]);

        static::send(
            'Error on the website: '.class_basename($e),
            $body,
            key: get_class($e).'|'.$e->getFile().'|'.$e->getLine(),
        );
    }
}
