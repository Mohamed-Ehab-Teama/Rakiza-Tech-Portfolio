<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When Settings → Security → "Require two-step sign-in" is on, a signed-in
 * user who has not set it up yet can only reach My profile (to set it up),
 * the help page and "Sign out". Every other dashboard page sends them to
 * the setup section of My profile.
 */
class RequireTwoFactor
{
    /** Route names that stay open while setting it up. */
    private const ALLOWED = ['admin.profile.*', 'admin.logout', 'admin.help'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasTwoFactor() && setting('require_two_factor') && ! $request->routeIs(...self::ALLOWED)) {
            return redirect()->to(route('admin.profile.edit').'#two-factor')
                ->with('error', 'Your team requires two-step sign-in. Turn it on below to use the dashboard.');
        }

        return $next($request);
    }
}
