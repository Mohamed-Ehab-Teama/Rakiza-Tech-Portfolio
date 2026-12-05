<?php

namespace App\Console\Commands;

use App\Support\Alerts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * php artisan rakiza:backup
 *
 * Saves a compressed copy of the database (mysqldump → .sql.gz) to
 * storage/app/private/backups, e.g. rakiza-2026-11-18-030000.sql.gz, then
 * deletes the oldest copies beyond config('backup.keep'). Settings:
 * config/backup.php. A failed backup is logged and emailed (App\Support\Alerts).
 *
 * It runs every night through Laravel's scheduler (routes/console.php),
 * which needs one cron line on the server:
 *     * * * * * cd /path/to/site && php artisan schedule:run >> /dev/null 2>&1
 *
 * To restore a backup:
 *     gunzip -c rakiza-2026-11-18-030000.sql.gz | mysql -u USER -p DATABASE
 */
class BackupDatabase extends Command
{
    protected $signature = 'rakiza:backup';

    protected $description = 'Save a compressed copy of the database to storage/app/private/backups';

    public function handle(): int
    {
        $db = config('database.connections.'.config('database.default'));

        if (! in_array($db['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            $this->error('Backups work with MySQL and MariaDB databases only.');

            return self::FAILURE;
        }

        try {
            $sql = $this->dump($db);
        } catch (Throwable $e) {
            Log::error('Database backup failed: '.$e->getMessage());
            $this->error('Backup failed: '.$e->getMessage());
            Alerts::send(
                'The nightly database backup failed',
                "The backup (php artisan rakiza:backup) did not run:\n\n".$e->getMessage()
                    ."\n\nCheck BACKUP_MYSQLDUMP and the database settings in .env, then run the command by hand to test it.",
            );

            return self::FAILURE;
        }

        $path = config('backup.directory').'/rakiza-'.now()->format('Y-m-d-His').'.sql.gz';
        Storage::disk('local')->put($path, gzencode($sql, 9));
        $this->info('Backup saved: storage/app/private/'.$path.' ('.number_format(Storage::disk('local')->size($path) / 1024, 1).' KB)');

        $deleted = $this->deleteOldBackups();
        if ($deleted > 0) {
            $this->line("Deleted {$deleted} older ".Str::plural('backup', $deleted).' (keeping the newest '.config('backup.keep').').');
        }

        return self::SUCCESS;
    }

    /** Run mysqldump and return the SQL it prints. */
    private function dump(array $db): string
    {
        // The password goes in a temporary options file, not on the command
        // line, where other users of the server could see it.
        $options = tempnam(sys_get_temp_dir(), 'rakiza-backup');
        file_put_contents($options, "[client]\npassword=\"".addcslashes((string) ($db['password'] ?? ''), '\\')."\"\n");

        try {
            $server = empty($db['unix_socket'])
                ? ['--host='.$db['host'], '--port='.$db['port']]
                : ['--socket='.$db['unix_socket']];

            $result = Process::timeout(600)->run([
                config('backup.mysqldump'),
                '--defaults-extra-file='.$options,   // must be the first option
                ...$server,
                '--user='.$db['username'],
                '--single-transaction',              // a consistent copy without locking the site
                '--quick',
                '--no-tablespaces',                  // needs a privilege shared hosting rarely gives
                '--default-character-set=utf8mb4',
                $db['database'],
            ]);
        } finally {
            @unlink($options);
        }

        if ($result->failed() || trim($result->output()) === '') {
            throw new RuntimeException(trim($result->errorOutput()) ?: 'mysqldump printed nothing.');
        }

        return $result->output();
    }

    /** Keep the newest config('backup.keep') backups; returns how many were deleted. */
    private function deleteOldBackups(): int
    {
        $backups = collect(Storage::disk('local')->files(config('backup.directory')))
            ->filter(fn (string $file) => preg_match('/^rakiza-[\d-]+\.sql\.gz$/', basename($file)))
            ->sort()   // the date in the name sorts them oldest → newest
            ->values();

        $old = $backups->slice(0, max(0, $backups->count() - max(1, (int) config('backup.keep'))));
        Storage::disk('local')->delete($old->all());

        return $old->count();
    }
}
