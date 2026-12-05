<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds browser security headers to every response (website and dashboard).
 * Registered for all requests in bootstrap/app.php.
 *
 *   X-Content-Type-Options   browsers must not guess file types
 *   X-Frame-Options          other sites can't show these pages in a frame
 *                            (stops "click-jacking"); CSP frame-ancestors is
 *                            the modern version of the same rule
 *   Referrer-Policy          other sites only see our domain, not full URLs
 *   Permissions-Policy       pages can't ask for the camera, microphone or location
 *   Content-Security-Policy  only rules that can't break the site: no plugins,
 *                            no <base> tag tricks, forms only post to this site.
 *                            (Script rules are left out: the pages use inline
 *                            scripts and CDN libraries.)
 *   Strict-Transport-Security  HTTPS in production only: browsers remember to
 *                            always use HTTPS for this site for a year
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            'Content-Security-Policy' => "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'",
        ];

        if ($request->isSecure() && app()->environment('production')) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        foreach ($headers as $name => $value) {
            // Keep a header the server or another part of the app already set.
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
