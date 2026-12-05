<?php

/*
|--------------------------------------------------------------------------
| Alert emails — App\Support\Alerts
|--------------------------------------------------------------------------
| Sent when a backup fails or the live site has an error
| (bootstrap/app.php → withExceptions → App\Support\Alerts::exception()).
*/

return [

    // Who gets them. Empty = the main email in Dashboard → Settings → Contact & social.
    'email' => env('ALERT_EMAIL'),

    // Email server errors (500s, failed commands) of the website?
    // On by default on the live site (APP_ENV=production) only.
    'errors' => (bool) env('ALERT_ON_ERRORS', env('APP_ENV') === 'production'),

    // The same alert is emailed at most once in this many minutes.
    'throttle_minutes' => (int) env('ALERT_THROTTLE_MINUTES', 60),

];
