<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Dashboard → My profile: your own name, email and password.
 * Changing the email or password needs your current password.
 * A new password signs you out on your other devices.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            // Laravel's current_password rule checks it against the signed-in user.
            'current_password' => [
                Rule::requiredIf(fn () => $request->filled('password') || $request->input('email') !== $user->email),
                'nullable',
                'current_password',
            ],
        ], [
            'current_password.required' => 'Enter your current password to change your email or password.',
            'current_password.current_password' => 'Your current password is not correct.',
        ]);

        $user->fill(['name' => $data['name'], 'email' => $data['email']]);
        $passwordChanged = ! empty($data['password']);
        if ($passwordChanged) {
            $user->password = $data['password'];
            // A new "remember me" token: other devices' "keep me signed in" stops working.
            $user->setRememberToken(Str::random(60));
        }
        $user->save();

        if ($passwordChanged) {
            // Your other open sessions are signed out by the auth.session middleware
            // (routes/admin.php). This browser stays signed in; if it used
            // "Keep me signed in", that cookie is renewed with the new token.
            if ($request->hasCookie(Auth::guard('web')->getRecallerName())) {
                Auth::guard('web')->login($user, true);
            }
            ActivityLog::record('password_changed', $user, description: 'Changed their password (other devices signed out)');

            return redirect()->route('admin.profile.edit')
                ->with('success', 'Your profile was saved. You were signed out on your other devices.');
        }

        return redirect()->route('admin.profile.edit')->with('success', 'Your profile was saved.');
    }

    /**
     * "Sign out of all other devices" — e.g. after using a shared computer.
     * Needs the current password (Laravel re-saves it, which ends the other sessions).
     */
    public function signOutOtherDevices(Request $request): RedirectResponse
    {
        $request->validateWithBag('devices', [
            'device_password' => ['required', 'current_password'],
        ], [
            'device_password.required' => 'Enter your password to sign out your other devices.',
            'device_password.current_password' => 'Your password is not correct.',
        ]);

        Auth::guard('web')->logoutOtherDevices($request->input('device_password'));
        $user = $request->user();
        $user->setRememberToken(Str::random(60));
        $user->save();
        if ($request->hasCookie(Auth::guard('web')->getRecallerName())) {
            Auth::guard('web')->login($user, true);
        }

        ActivityLog::record('signed_out_others', $user, description: 'Signed out of all other devices');

        return redirect()->route('admin.profile.edit')->with('success', 'You were signed out on all your other devices.');
    }
}
