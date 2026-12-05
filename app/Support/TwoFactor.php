<?php

namespace App\Support;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Two-step sign-in with an authenticator app (Google Authenticator,
 * Microsoft Authenticator, 1Password…), the standard "TOTP" way:
 *
 *   1. My profile → Turn on: a secret is made and shown as a QR code.
 *   2. The user scans it and types the 6-digit code once to confirm.
 *   3. From then on, signing in asks for the current code (or a one-time
 *      recovery code, for when the phone is lost).
 *
 * Codes change every 30 seconds; one window before/after is accepted for
 * clocks that are a little off, and a code that was already used is refused.
 */
class TwoFactor
{
    /** How many recovery codes a user gets. */
    public const RECOVERY_CODES = 8;

    public function __construct(private Google2FA $engine = new Google2FA) {}

    public function newSecret(): string
    {
        return $this->engine->generateSecretKey(32);
    }

    /** The otpauth:// address the QR code holds (app name + account + secret). */
    public function otpauthUrl(User $user, string $secret): string
    {
        return $this->engine->getQRCodeUrl(setting('site_name') ?: config('app.name'), $user->email, $secret);
    }

    /** The QR code as an inline <svg> (no files, no outside service sees the secret). */
    public function qrCodeSvg(User $user, string $secret): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd));
        $svg = $writer->writeString($this->otpauthUrl($user, $secret));

        // Drop the leading XML declaration so the SVG can sit inside the HTML page.
        return trim(preg_replace('/^<\?xml.*?\?>/', '', $svg));
    }

    /** "ABCD EFGH …" — the secret in groups of four, for typing it in by hand. */
    public function formatSecret(string $secret): string
    {
        return trim(chunk_split($secret, 4, ' '));
    }

    /**
     * Is $code the current code for $secret? On success with a $user, the code's
     * time window is remembered so the same code cannot be used again.
     */
    public function verify(string $secret, string $code, ?User $user = null): bool
    {
        $code = preg_replace('/\s+/', '', $code);
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        // With an "old window" given (0 = none yet) the library returns the exact
        // window the code matched, or false; codes from that window or older fail.
        $window = $this->engine->verifyKeyNewer($secret, $code, (int) ($user?->two_factor_last_window ?? 0), 1);
        if ($window === false) {
            return false;
        }

        if ($user) {
            $user->forceFill(['two_factor_last_window' => (int) $window])->save();
        }

        return true;
    }

    /** New recovery codes like "k3J9a-Qp2Lm" (shown once, stored encrypted). */
    public function newRecoveryCodes(): array
    {
        return collect(range(1, self::RECOVERY_CODES))
            ->map(fn () => Str::random(5).'-'.Str::random(5))
            ->all();
    }

    /** Use up one recovery code; true when it was valid (it then stops working). */
    public function useRecoveryCode(User $user, string $code): bool
    {
        $codes = $user->two_factor_recovery_codes ?? [];
        $code = trim($code);

        foreach ($codes as $i => $stored) {
            if ($code !== '' && hash_equals($stored, $code)) {
                unset($codes[$i]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    /** For tests: the current code of a secret. */
    public function currentCode(string $secret): string
    {
        return $this->engine->getCurrentOtp($secret);
    }
}
