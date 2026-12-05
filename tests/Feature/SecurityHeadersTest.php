<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Browser security headers (App\Http\Middleware\SecurityHeaders) and
 * HTTPS-only cookies (config/session.php).
 */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_sends_the_security_headers(): void
    {
        foreach (['/', '/projects', '/privacy', '/admin/login', '/no-such-page'] as $url) {
            $this->get($url)
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
                ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'")
                ->assertHeaderMissing('Strict-Transport-Security');
        }
    }

    public function test_https_in_production_tells_browsers_to_always_use_https(): void
    {
        $this->app['env'] = 'production';

        $this->get('https://rakiza.example/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->get('http://rakiza.example/')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_session_cookies_are_https_only_when_the_site_uses_https(): void
    {
        $this->assertTrue($this->sessionConfigFor('https://rakiza.example')['secure']);
        $this->assertFalse($this->sessionConfigFor('http://rakiza-tech-landing-page.test')['secure']);
    }

    /** config/session.php as it would be read with this APP_URL. */
    private function sessionConfigFor(string $appUrl): array
    {
        $saved = $_SERVER['APP_URL'] ?? null;
        $_SERVER['APP_URL'] = $appUrl;

        try {
            return require config_path('session.php');
        } finally {
            if ($saved === null) {
                unset($_SERVER['APP_URL']);
            } else {
                $_SERVER['APP_URL'] = $saved;
            }
        }
    }
}
