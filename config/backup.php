<?php

/*
|--------------------------------------------------------------------------
| Database backups — php artisan rakiza:backup
|--------------------------------------------------------------------------
| Run every night by Laravel's scheduler (routes/console.php). Files are
| saved on the private "local" disk, in storage/app/private/backups, so they
| can never be downloaded through the website.
*/

return [

    // Folder inside storage/app/private.
    'directory' => 'backups',

    // How many backups to keep. After each backup, older ones are deleted.
    'keep' => (int) env('BACKUP_KEEP', 14),

    // Time of the nightly backup (server time, 24-hour clock).
    'time' => env('BACKUP_TIME', '03:00'),

    // The mysqldump program. Give its full path when it isn't on the server's
    // PATH, e.g. "F:/Programs/laragon/bin/mysql/mysql-8.0.30-winx64/bin/mysqldump.exe".
    'mysqldump' => env('BACKUP_MYSQLDUMP', 'mysqldump'),

];
