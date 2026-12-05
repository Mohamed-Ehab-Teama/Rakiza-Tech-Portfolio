<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\Settings;
use App\Support\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Two-step sign-in with an authenticator app: setting it up in My profile,
 * the code step after the password, recovery codes, the "require it" setting
 * and the Super Admin reset.
 */
class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function twoFactor(): TwoFactor
    {
        return app(TwoFactor::class);
    }

    /** A user with two-step sign-in already on. */
    private function userWithTwoFactor(array $attributes = []): User
    {
        $user = $this->superAdmin(['email' => 'boss@rakiza.test', 'password' => 'secret-123'] + $attributes);
        $user->forceFill([
            'two_factor_secret' => $this->twoFactor()->newSecret(),
            'two_factor_recovery_codes' => ['aaaaa-11111', 'bbbbb-22222'],
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $user;
    }

    public function test_it_can_be_set_up_from_my_profile(): void
    {
        $user = $this->userWithRole('Editor', ['password' => 'secret-123']);

        $this->actingAs($user)->get('/admin/profile')->assertOk()->assertSee('Set up two-step sign-in');

        // Wrong password → nothing happens.
        $this->actingAs($user)->post('/admin/profile/two-factor', ['two_factor_password' => 'nope'])
            ->assertSessionHasErrorsIn('twofactor', 'two_factor_password');
        $this->assertNull($user->fresh()->two_factor_secret);

        $this->actingAs($user)->post('/admin/profile/two-factor', ['two_factor_password' => 'secret-123'])
            ->assertRedirect('/admin/profile#two-factor');
        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertFalse($user->hasTwoFactor());   // not on until a code is confirmed

        $this->actingAs($user)->get('/admin/profile')->assertOk()
            ->assertSee('<svg', false)
            ->assertSee($this->twoFactor()->formatSecret($user->two_factor_secret));

        $this->actingAs($user)->post('/admin/profile/two-factor/confirm', ['code' => '000000'])
            ->assertSessionHasErrorsIn('twofactor', 'code');

        $this->actingAs($user)->post('/admin/profile/two-factor/confirm', ['code' => $this->twoFactor()->currentCode($user->two_factor_secret)])
            ->assertRedirect('/admin/profile#two-factor')
            ->assertSessionHas('recovery_codes', fn ($codes) => count($codes) === TwoFactor::RECOVERY_CODES);

        $this->assertTrue($user->fresh()->hasTwoFactor());
        $this->assertDatabaseHas('activity_logs', ['action' => 'two_factor_enabled', 'user_id' => $user->id]);

        // The secret and codes are stored encrypted, never as plain text.
        $raw = DB::table('users')->where('id', $user->id)->first();
        $this->assertNotSame($user->fresh()->two_factor_secret, $raw->two_factor_secret);
    }

    public function test_signing_in_asks_for_the_code_after_the_password(): void
    {
        $user = $this->userWithTwoFactor();

        $this->post('/admin/login', ['email' => 'boss@rakiza.test', 'password' => 'secret-123'])
            ->assertRedirect('/admin/two-factor-challenge');
        $this->assertGuest();   // the password alone does not sign in

        $this->get('/admin/two-factor-challenge')->assertOk()->assertSee('Code from your app');
        $this->get('/admin')->assertRedirect('/admin/login');

        $this->post('/admin/two-factor-challenge', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $code = $this->twoFactor()->currentCode($user->two_factor_secret);
        $this->post('/admin/two-factor-challenge', ['code' => $code])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);

        // The same code cannot be used a second time.
        $this->post('/admin/logout');
        $this->post('/admin/login', ['email' => 'boss@rakiza.test', 'password' => 'secret-123']);
        $this->post('/admin/two-factor-challenge', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_the_code_step_expires_and_cannot_be_reached_directly(): void
    {
        $this->userWithTwoFactor();

        $this->get('/admin/two-factor-challenge')->assertRedirect('/admin/login');

        $this->post('/admin/login', ['email' => 'boss@rakiza.test', 'password' => 'secret-123']);
        $this->travel(6)->minutes();
        $this->post('/admin/two-factor-challenge', ['code' => '123456'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_wrong_codes_are_limited(): void
    {
        $user = $this->userWithTwoFactor();
        $this->post('/admin/login', ['email' => 'boss@rakiza.test', 'password' => 'secret-123']);

        foreach (range(1, 5) as $i) {
            $this->post('/admin/two-factor-challenge', ['code' => '000000']);
        }

        $this->post('/admin/two-factor-challenge', ['code' => $this->twoFactor()->currentCode($user->two_factor_secret)])
            ->assertSessionHasErrors(['code' => 'Too many wrong codes. Try again in 60 seconds.']);
        $this->assertGuest();
    }

    public function test_a_recovery_code_works_once(): void
    {
        $user = $this->userWithTwoFactor();

        $this->post('/admin/login', ['email' => 'boss@rakiza.test', 'password' => 'secret-123']);
        $this->post('/admin/two-factor-challenge', ['recovery_code' => 'aaaaa-11111'])
            ->assertRedirect('/admin')
            ->assertSessionHas('warning');
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['bbbbb-22222'], $user->fresh()->two_factor_recovery_codes);

        $this->post('/admin/logout');
        $this->post('/admin/login', ['email' => 'boss@rakiza.test', 'password' => 'secret-123']);
        $this->post('/admin/two-factor-challenge', ['recovery_code' => 'aaaaa-11111'])->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_it_can_be_turned_off_and_codes_renewed_with_the_password(): void
    {
        $user = $this->userWithTwoFactor();

        $this->actingAs($user)->post('/admin/profile/two-factor/recovery-codes', ['two_factor_password' => 'secret-123'])
            ->assertSessionHas('recovery_codes');
        $this->assertNotContains('aaaaa-11111', $user->fresh()->two_factor_recovery_codes);

        $this->actingAs($user)->delete('/admin/profile/two-factor', ['two_factor_password' => 'wrong'])
            ->assertSessionHasErrorsIn('twofactor', 'two_factor_password');
        $this->assertTrue($user->fresh()->hasTwoFactor());

        $this->actingAs($user)->delete('/admin/profile/two-factor', ['two_factor_password' => 'secret-123']);
        $user->refresh();
        $this->assertFalse($user->hasTwoFactor());
        $this->assertNull($user->two_factor_secret);

        // Signing in is back to the password only.
        $this->post('/admin/logout');
        $this->post('/admin/login', ['email' => 'boss@rakiza.test', 'password' => 'secret-123'])->assertRedirect('/admin');
    }

    public function test_when_required_users_without_it_are_sent_to_set_it_up(): void
    {
        app(Settings::class)->set(['require_two_factor' => true]);
        $editor = $this->userWithRole('Editor');

        $this->actingAs($editor)->get('/admin/projects')->assertRedirect('/admin/profile#two-factor');
        $this->actingAs($editor)->get('/admin')->assertRedirect('/admin/profile#two-factor');
        $this->actingAs($editor)->get('/admin/profile')->assertOk();
        $this->actingAs($editor)->get('/admin/help')->assertOk();

        $this->flushSession();   // a new browser (auth.session remembers one user per session)
        $this->actingAs($this->userWithTwoFactor())->get('/admin/projects')->assertOk();
    }

    public function test_only_super_admins_see_and_change_the_security_settings(): void
    {
        $this->seedPermissions();
        $manager = $this->userWithPermissions(['settings.view', 'settings.update']);

        $this->actingAs($manager)->get('/admin/settings')->assertOk()->assertDontSee('Security');
        $this->actingAs($manager)->get('/admin/settings/security')->assertNotFound();
        $this->actingAs($manager)->put('/admin/settings/security', ['require_two_factor' => '1'])->assertNotFound();
        $this->assertFalse((bool) setting('require_two_factor'));

        $admin = $this->superAdmin();
        $this->actingAs($admin)->get('/admin/settings/security')->assertOk()->assertSee('Require two-step sign-in');
        $this->actingAs($admin)->put('/admin/settings/security', ['require_two_factor' => '1'])->assertRedirect('/admin/settings/security');
        $this->assertTrue((bool) app(Settings::class)->get('require_two_factor'));
    }

    public function test_a_super_admin_can_reset_it_for_someone_else(): void
    {
        $owner = $this->userWithTwoFactor();
        $editor = $this->userWithRole('Editor');
        $editor->forceFill(['two_factor_secret' => $this->twoFactor()->newSecret(), 'two_factor_confirmed_at' => now()])->save();

        $this->actingAs($owner)->get("/admin/users/{$editor->id}/edit")->assertSee('Turn off two-step sign-in');
        $this->actingAs($owner)->delete("/admin/users/{$editor->id}/two-factor")->assertRedirect("/admin/users/{$editor->id}/edit");
        $this->assertFalse($editor->fresh()->hasTwoFactor());

        // Someone who manages users but is not a Super Admin cannot.
        $manager = $this->userWithPermissions(['users.view', 'users.update']);
        $this->flushSession();
        $this->actingAs($manager)->delete("/admin/users/{$owner->id}/two-factor")->assertForbidden();
        $this->assertTrue($owner->fresh()->hasTwoFactor());
    }

    public function test_make_admin_switches_it_off(): void
    {
        $this->userWithTwoFactor();

        $this->artisan('rakiza:make-admin', ['email' => 'boss@rakiza.test'])->assertSuccessful();

        $this->assertFalse(User::where('email', 'boss@rakiza.test')->first()->hasTwoFactor());
    }
}
