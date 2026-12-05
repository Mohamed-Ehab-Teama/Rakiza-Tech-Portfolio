<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * php artisan rakiza:backup (app/Console/Commands/BackupDatabase.php).
 * mysqldump itself is faked: these tests check what the command asks it
 * for and what it does with the result.
 */
class BackupCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config([
            'database.default' => 'mysql',
            'database.connections.mysql' => [
                'driver' => 'mysql', 'host' => 'db.example', 'port' => '3306', 'unix_socket' => '',
                'database' => 'rakiza', 'username' => 'rakiza_user', 'password' => 'se"cr\\et',
            ],
        ]);
    }

    public function test_a_compressed_backup_is_saved(): void
    {
        $optionsFile = null;
        Process::fake(function (PendingProcess $process) use (&$optionsFile) {
            // While mysqldump runs, the password waits for it in a temporary file.
            $optionsFile = substr($process->command[1], strlen('--defaults-extra-file='));
            $this->assertStringContainsString('password="se"cr\\\\et"', file_get_contents($optionsFile));

            return Process::result("-- MySQL dump\nCREATE TABLE `projects` (`id` int);\n");
        });

        $this->artisan('rakiza:backup')->assertSuccessful()->expectsOutputToContain('Backup saved');

        $files = Storage::disk('local')->files('backups');
        $this->assertCount(1, $files);
        $this->assertMatchesRegularExpression('#^backups/rakiza-\d{4}-\d{2}-\d{2}-\d{6}\.sql\.gz$#', $files[0]);
        $this->assertStringContainsString('CREATE TABLE `projects`', gzdecode(Storage::disk('local')->get($files[0])));

        Process::assertRan(function (PendingProcess $process) {
            $command = $process->command;

            return $command[0] === 'mysqldump'
                && in_array('--host=db.example', $command, true)
                && in_array('--user=rakiza_user', $command, true)
                && in_array('--single-transaction', $command, true)
                && end($command) === 'rakiza'
                && ! str_contains(implode(' ', $command), 'se"cr');   // never the password itself
        });
        $this->assertFileDoesNotExist($optionsFile);   // the password file is deleted afterwards
    }

    public function test_only_the_newest_backups_are_kept(): void
    {
        config(['backup.keep' => 3]);
        foreach (['2026-01-01', '2026-01-02', '2026-01-03'] as $day) {
            Storage::disk('local')->put("backups/rakiza-{$day}-030000.sql.gz", 'old backup');
        }
        Storage::disk('local')->put('backups/notes.txt', 'not a backup');
        Process::fake(['*' => Process::result('-- MySQL dump')]);

        $this->artisan('rakiza:backup')->assertSuccessful()->expectsOutputToContain('Deleted 1 older backup');

        $files = Storage::disk('local')->files('backups');
        $this->assertNotContains('backups/rakiza-2026-01-01-030000.sql.gz', $files);   // the oldest is gone
        $this->assertContains('backups/rakiza-2026-01-02-030000.sql.gz', $files);
        $this->assertContains('backups/rakiza-2026-01-03-030000.sql.gz', $files);
        $this->assertContains('backups/notes.txt', $files);   // other files are never touched
        $this->assertCount(4, $files);
    }

    public function test_a_failed_dump_is_reported_and_logged_and_nothing_is_saved(): void
    {
        Process::fake(['*' => Process::result(errorOutput: 'mysqldump: Got error: 1045: Access denied', exitCode: 2)]);
        Log::shouldReceive('error')->once()->withArgs(fn (string $message) => str_contains($message, 'Access denied'));

        config(['mail.default' => 'array', 'alerts.email' => 'owner@rakiza.example']);

        $this->artisan('rakiza:backup')->assertFailed()->expectsOutputToContain('Access denied');

        $this->assertSame([], Storage::disk('local')->files('backups'));

        // The owner is emailed about it.
        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $email = $sent->first()->getOriginalMessage();
        $this->assertSame('owner@rakiza.example', $email->getTo()[0]->getAddress());
        $this->assertStringContainsString('backup failed', $email->getSubject());
        $this->assertStringContainsString('Access denied', $email->getTextBody());
    }

    public function test_only_mysql_and_mariadb_are_supported(): void
    {
        config(['database.default' => 'sqlite']);
        Process::fake();

        $this->artisan('rakiza:backup')->assertFailed()->expectsOutputToContain('MySQL and MariaDB');

        Process::assertNothingRan();
    }

    public function test_the_backup_runs_every_night_at_3(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'rakiza:backup'));

        $this->assertNotNull($event);
        $this->assertSame('0 3 * * *', $event->expression);
    }
}
