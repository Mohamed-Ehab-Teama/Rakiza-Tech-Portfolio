<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The second step of signing in, for accounts with two-step sign-in on.
 *
 * LoginController checks the password and, instead of signing in, keeps
 * {id, remember, at} in the session under "two_factor.login" and sends the
 * user here. Only a correct 6-digit code from their app (or one of their
 * recovery codes) within 5 minutes finishes the sign-in.
 * 5 wrong codes per account → wait a minute.
 */
class TwoFactorChallengeController extends Controller
{
    /** Minutes the password step stays valid. */
    private const EXPIRES = 5;

    public function show(Request $request): View|RedirectResponse
    {
        if (! $this->pendingUser($request)) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.two-factor-challenge');
    }

    public function store(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'That took too long. Please sign in again.']);
        }

        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:40'],
        ]);

        $key = 'two-factor|'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'code' => 'Too many wrong codes. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        $usedRecovery = filled($data['recovery_code'] ?? null);
        $valid = $usedRecovery
            ? $twoFactor->useRecoveryCode($user, $data['recovery_code'])
            : $twoFactor->verify($user->two_factor_secret, (string) ($data['code'] ?? ''), $user);

        if (! $valid) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                $usedRecovery ? 'recovery_code' : 'code' => $usedRecovery
                    ? 'That recovery code is not valid (each one works only once).'
                    : 'That code is not correct. Use the newest code from your app.',
            ]);
        }

        RateLimiter::clear($key);
        $remember = (bool) $request->session()->pull('two_factor.login.remember');
        $request->session()->forget('two_factor.login');

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        ActivityLog::record('signed_in', $user, description: $usedRecovery ? 'Signed in with a recovery code' : 'Signed in');

        $redirect = redirect()->intended(route('admin.dashboard'));
        if ($usedRecovery) {
            $left = count($user->two_factor_recovery_codes ?? []);
            $redirect->with('warning', "You used a recovery code; {$left} left. If you lost your phone, turn two-step sign-in off and on again in My profile.");
        }

        return $redirect;
    }

    /** The user who passed the password step in the last few minutes, if any. */
    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get('two_factor.login');
        if (! $pending || now()->timestamp - ($pending['at'] ?? 0) > self::EXPIRES * 60) {
            $request->session()->forget('two_factor.login');

            return null;
        }

        $user = User::find($pending['id'] ?? null);

        return $user && $user->is_active && $user->hasTwoFactor() ? $user : null;
    }
}
