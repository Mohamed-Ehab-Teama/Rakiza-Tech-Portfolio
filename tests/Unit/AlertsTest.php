<?php

namespace Tests\Unit;

use App\Support\Alerts;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * App\Support\Alerts — the owner's alert emails.
 */
class AlertsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'array']);
    }

    private function sent()
    {
        return app('mailer')->getSymfonyTransport()->messages();
    }

    public function test_an_alert_goes_to_the_alert_email(): void
    {
        config(['alerts.email' => 'ops@rakiza.example']);

        $this->assertTrue(Alerts::send('Disk full', 'Free some space.'));

        $email = $this->sent()->first()->getOriginalMessage();
        $this->assertSame('ops@rakiza.example', $email->getTo()[0]->getAddress());
        $this->assertSame('['.config('app.name').'] Disk full', $email->getSubject());
        $this->assertSame('Free some space.', $email->getTextBody());
    }

    public function test_without_an_alert_email_the_main_email_is_used(): void
    {
        config(['alerts.email' => null]);
        app(Settings::class)->set(['contact_email' => 'hello@rakiza.example']);

        Alerts::send('Something broke', 'Details');

        $this->assertSame('hello@rakiza.example', $this->sent()->first()->getOriginalMessage()->getTo()[0]->getAddress());
    }

    public function test_the_same_alert_is_sent_only_once_per_window(): void
    {
        config(['alerts.email' => 'ops@rakiza.example', 'alerts.throttle_minutes' => 60]);

        $this->assertTrue(Alerts::send('Error on /projects', 'first'));
        $this->assertFalse(Alerts::send('Error on /projects', 'second'));
        $this->assertTrue(Alerts::send('Another problem', 'third'));
        $this->assertCount(2, $this->sent());

        $this->travel(61)->minutes();
        $this->assertTrue(Alerts::send('Error on /projects', 'again later'));
        $this->assertCount(3, $this->sent());
    }

    public function test_server_errors_are_emailed_once_when_switched_on(): void
    {
        config(['alerts.email' => 'ops@rakiza.example', 'alerts.errors' => true]);
        Route::get('/boom', fn () => throw new RuntimeException('Database is on fire'));

        $this->get('/boom')->assertStatus(500);
        $this->get('/boom')->assertStatus(500);   // the same error again: no second email

        $this->assertCount(1, $this->sent());
        $email = $this->sent()->first()->getOriginalMessage();
        $this->assertSame('['.config('app.name').'] Error on the website: RuntimeException', $email->getSubject());
        $this->assertStringContainsString('Database is on fire', $email->getTextBody());
        $this->assertStringContainsString('GET http://', $email->getTextBody());
    }

    public function test_errors_are_not_emailed_when_switched_off_or_not_reported(): void
    {
        config(['alerts.email' => 'ops@rakiza.example', 'alerts.errors' => false]);
        Route::get('/boom', fn () => throw new RuntimeException('Quiet'));
        $this->get('/boom')->assertStatus(500);

        config(['alerts.errors' => true]);
        $this->get('/no-such-page')->assertNotFound();   // 404s are not errors

        $this->assertCount(0, $this->sent());
    }

    public function test_error_alerts_are_on_by_default_only_in_production(): void
    {
        $this->assertFalse((bool) config('alerts.errors'));   // tests run as APP_ENV=testing
    }
}
