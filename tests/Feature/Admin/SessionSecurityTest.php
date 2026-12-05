<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A new password ends the account's other sessions (auth.session middleware
 * on the dashboard routes) and "Sign out of all other devices" in My profile.
 *
 * forgetGuards() between requests makes each request load the user fresh
 * from the database, like a real new request from that browser would.
 */
class SessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(string $email, string $password): void
    {
        $this->post('/admin/login', ['email' => $email, 'password' => $password])->assertRedirect('/admin');
        $this->app['auth']->forgetGuards();
        $this->get('/admin')->assertOk();   // the session now remembers the password it signed in with
        $this->app['auth']->forgetGuards();
    }

    public function test_an_open_session_is_signed_out_when_the_password_is_changed_elsewhere(): void
    {
        $user = $this->superAdmin(['email' => 'boss@rakiza.test', 'password' => 'secret-123']);
        $this->signIn('boss@rakiza.test', 'secret-123');

        // The password is changed from another device (or by another admin).
        User::find($user->id)->update(['password' => 'brand-new-456']);

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_changing_your_own_password_keeps_you_signed_in_here(): void
    {
        $user = $this->superAdmin(['email' => 'boss@rakiza.test', 'password' => 'secret-123']);
        $this->signIn('boss@rakiza.test', 'secret-123');
        $oldToken = $user->fresh()->getRememberToken();

        $this->put('/admin/profile', [
            'name' => $user->name, 'email' => 'boss@rakiza.test',
            'password' => 'brand-new-456', 'password_confirmation' => 'brand-new-456',
            'current_password' => 'secret-123',
        ])->assertRedirect('/admin/profile')->assertSessionHas('success');
        $this->app['auth']->forgetGuards();

        $this->get('/admin')->assertOk();
        $this->assertNotSame($oldToken, $user->fresh()->getRememberToken());   // "remember me" devices are out
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'password_changed']);
    }

    public function test_an_admin_setting_a_new_password_resets_remember_me(): void
    {
        $admin = $this->superAdmin();
        $editor = $this->userWithRole('Editor');
        $oldToken = $editor->getRememberToken();

        $this->actingAs($admin)->put("/admin/users/{$editor->id}", [
            'name' => $editor->name, 'email' => $editor->email, 'role' => 'Editor', 'is_active' => '1',
            'password' => 'brand-new-456', 'password_confirmation' => 'brand-new-456',
        ])->assertRedirect('/admin/users');

        $this->assertNotSame($oldToken, $editor->fresh()->getRememberToken());
    }

    public function test_sign_out_of_all_other_devices_needs_the_password(): void
    {
        $user = $this->superAdmin(['email' => 'boss@rakiza.test', 'password' => 'secret-123']);
        $this->signIn('boss@rakiza.test', 'secret-123');

        $this->post('/admin/profile/sign-out-others', ['device_password' => 'wrong'])
            ->assertSessionHasErrorsIn('devices', 'device_password');
        $this->app['auth']->forgetGuards();

        $hashBefore = $user->fresh()->password;
        $this->post('/admin/profile/sign-out-others', ['device_password' => 'secret-123'])
            ->assertRedirect('/admin/profile')->assertSessionHas('success');
        $this->app['auth']->forgetGuards();

        // The password was re-saved (same password, new hash): other sessions no longer match it…
        $this->assertNotSame($hashBefore, $user->fresh()->password);
        // …but this one does.
        $this->get('/admin')->assertOk();
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'signed_out_others']);
    }
}
