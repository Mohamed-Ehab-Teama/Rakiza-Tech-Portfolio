<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * My profile → Two-step sign-in (an authenticator app on your phone).
 *
 *   enable    password → a new secret, shown as a QR code (not on yet)
 *   confirm   the 6-digit code from the app → on; 8 recovery codes shown once
 *   codes     password → 8 new recovery codes (the old ones stop working)
 *   disable   password → off
 *
 * Users → edit: a Super Admin can switch it off for someone who lost their
 * phone and their recovery codes (UserController::resetTwoFactor).
 * All forms use the "twofactor" error bag so their errors stay in this section.
 */
class TwoFactorController extends Controller
{
    public function __construct(private TwoFactor $twoFactor) {}

    public function enable(Request $request): RedirectResponse
    {
        $this->checkPassword($request);
        $user = $request->user();

        // A fresh secret each time: an earlier, unconfirmed one stops working.
        $user->forceFill([
            'two_factor_secret' => $this->twoFactor->newSecret(),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_window' => null,
        ])->save();

        return $this->back('Scan the QR code with your authenticator app, then type the 6-digit code it shows.');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->hasTwoFactor() || blank($user->two_factor_secret), 404);

        $request->validateWithBag('twofactor', ['code' => ['required', 'string', 'max:20']], [
            'code.required' => 'Type the 6-digit code from your app.',
        ]);

        if (! $this->twoFactor->verify($user->two_factor_secret, $request->input('code'), $user)) {
            throw ValidationException::withMessages(['code' => 'That code is not correct. Check the time on your phone and try the newest code.'])
                ->errorBag('twofactor');
        }

        $codes = $this->twoFactor->newRecoveryCodes();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => $codes])->save();
        ActivityLog::record('two_factor_enabled', $user, description: 'Turned on two-step sign-in');

        return $this->back('Two-step sign-in is on. Save your recovery codes now.')->with('recovery_codes', $codes);
    }

    public function recoveryCodes(Request $request): RedirectResponse
    {
        $this->checkPassword($request);
        $user = $request->user();
        abort_unless($user->hasTwoFactor(), 404);

        $codes = $this->twoFactor->newRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();
        ActivityLog::record('two_factor_codes', $user, description: 'Made new two-step sign-in recovery codes');

        return $this->back('New recovery codes made. The old ones no longer work.')->with('recovery_codes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $this->checkPassword($request);
        $user = $request->user();
        $wasOn = $user->hasTwoFactor();
        $user->disableTwoFactor();

        if ($wasOn) {
            ActivityLog::record('two_factor_disabled', $user, description: 'Turned off two-step sign-in');
        }

        return $this->back($wasOn ? 'Two-step sign-in is off.' : 'Setup cancelled.');
    }

    private function checkPassword(Request $request): void
    {
        $request->validateWithBag('twofactor', [
            'two_factor_password' => ['required', 'current_password'],
        ], [
            'two_factor_password.required' => 'Enter your password to continue.',
            'two_factor_password.current_password' => 'Your password is not correct.',
        ]);
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->to(route('admin.profile.edit').'#two-factor')->with('success', $message);
    }

    /** Used by the view: QR code + typed secret for a user who is setting it up. */
    public static function setupFor(User $user): ?array
    {
        if ($user->hasTwoFactor() || blank($user->two_factor_secret)) {
            return null;
        }
        $twoFactor = app(TwoFactor::class);

        return [
            'qr' => $twoFactor->qrCodeSvg($user, $user->two_factor_secret),
            'secret' => $twoFactor->formatSecret($user->two_factor_secret),
        ];
    }
}
