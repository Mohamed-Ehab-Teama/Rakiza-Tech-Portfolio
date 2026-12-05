<?php

namespace Tests\Unit;

use App\Support\Alerts;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
