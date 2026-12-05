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
        if (! Cache::add($key, true, now()->addMinutes(max(1, (int) config('alerts.throttle_minutes'))))) {
            return false;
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
}
