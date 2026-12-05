<?php

/*
|--------------------------------------------------------------------------
| Alert emails — App\Support\Alerts
|--------------------------------------------------------------------------
| Sent when a backup fails or the live site has an error.
*/

return [

    // Who gets them. Empty = the main email in Dashboard → Settings → Contact & social.
    'email' => env('ALERT_EMAIL'),

    // The same alert is emailed at most once in this many minutes.
    'throttle_minutes' => (int) env('ALERT_THROTTLE_MINUTES', 60),

];
