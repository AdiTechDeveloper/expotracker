<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $attrs = []): User
    {
        return User::factory()->withoutTwoFactor()->create(array_merge([
            'username' => 'boss',
            'email' => 'boss@example.com',
        ], $attrs));
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Username or email')
            ->assertSee('rel="icon" type="image/png" href="http://localhost/theaditech_favicon.png"', false)
            ->assertSee('expotracker_logo.png', false)
            ->assertSee('width: min(14rem, 80vw)', false)
            ->assertSee('theaditech_logo.svg', false)
            ->assertSee('max-width: 10rem', false)
            ->assertSee('https://theaditech.com', false);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_user_can_log_in_with_username_or_email(): void
    {
        $this->admin();

        $this->post('/login', ['login' => 'BOSS', 'password' => 'Password@123'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', ['login' => 'boss@example.com', 'password' => 'Password@123'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertNotNull(User::first()->last_login_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login']);
    }

    public function test_wrong_password_gives_generic_error_and_is_logged(): void
    {
        $this->admin();

        $this->from('/login')->post('/login', ['login' => 'boss', 'password' => 'nope'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['login' => trans('auth.failed')]);
        $this->from('/login')->post('/login', ['login' => 'ghost', 'password' => 'nope'])
            ->assertSessionHasErrors(['login' => trans('auth.failed')]);

        $this->assertGuest();
        $this->assertSame(2, ActivityLog::where('action', 'auth.login_failed')->count());
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $this->admin();
        User::factory()->withoutTwoFactor()->inactive()->create(['username' => 'sleepy']);

        $this->post('/login', ['login' => 'sleepy', 'password' => 'Password@123'])
            ->assertSessionHasErrors(['login' => trans('auth.failed')]);
        $this->assertGuest();
    }

    public function test_progressive_lockout_after_repeated_failures(): void
    {
        $this->admin();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => 'boss', 'password' => 'wrong']);
        }
        // Locked: even the right password is refused.
        $this->post('/login', ['login' => 'boss', 'password' => 'Password@123']);
        $this->assertGuest();

        // First lock is 1 minute.
        $this->travel(2)->minutes();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => 'boss', 'password' => 'wrong']);
        }

        // Second lock is 5 minutes: still locked after 2 minutes (rate limiter has reset by then).
        $this->travel(2)->minutes();
        $this->post('/login', ['login' => 'boss', 'password' => 'Password@123'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.lockout']);

        $this->travel(4)->minutes();
        $this->post('/login', ['login' => 'boss', 'password' => 'Password@123'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_admin_with_two_factor_gets_challenge(): void
    {
        User::factory()->create(['username' => 'secure']);

        $this->post('/login', ['login' => 'secure', 'password' => 'Password@123'])
            ->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
    }

    public function test_admin_without_two_factor_is_allowed_when_optional(): void
    {
        config()->set('expotrack.security.require_admin_2fa', false);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get(route('security.show'))->assertOk()->assertDontSee('mandatory for super admins');
    }

    public function test_admin_without_two_factor_must_set_it_up_when_required(): void
    {
        config()->set('expotrack.security.require_admin_2fa', true);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin')->assertRedirect(route('security.show'));
        $this->actingAs($admin)->get(route('security.show'))->assertOk()->assertSee('mandatory for super admins');
    }

    public function test_admin_with_two_factor_reaches_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertOk();
    }

    public function test_must_change_password_is_enforced(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($user)->get('/admin')->assertRedirect(route('password.change'));
        $this->actingAs($user)->get('/')->assertRedirect(route('password.change'));

        $this->actingAs($user)->put(route('password.change.update'), [
            'current_password' => 'Password@123',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->actingAs($user)->put(route('password.change.update'), [
            'current_password' => 'Password@123',
            'password' => 'N3w-Strong!Pass',
            'password_confirmation' => 'N3w-Strong!Pass',
        ])->assertRedirect(route('home'));

        $this->assertFalse($user->fresh()->must_change_password);
        $this->actingAs($user->fresh())->get('/admin')->assertOk();
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.password_changed']);
    }

    public function test_idle_session_is_logged_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin')->assertOk();
        $this->travel(config('expotrack.security.idle_timeout_minutes') + 1)->minutes();
        $this->get('/admin')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        User::factory()->create(); // keep another active super admin
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin')->assertOk();
        $user->update(['is_active' => false]);
        $this->get('/admin')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_last_active_super_admin_cannot_be_deactivated_or_deleted(): void
    {
        $only = User::factory()->create();

        try {
            $only->update(['is_active' => false]);
            $this->fail('Expected a validation exception.');
        } catch (ValidationException) {
        }
        $this->assertTrue($only->fresh()->is_active);

        $this->expectException(ValidationException::class);
        $only->delete();
    }

    public function test_logout_invalidates_session(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.logout']);
    }

    public function test_password_reset_link_can_be_requested(): void
    {
        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHasErrors('email');
    }

    public function test_admin_can_confirm_password_and_enable_two_factor(): void
    {
        $admin = \App\Models\User::factory()->withoutTwoFactor()->create();

        // Wrong password is rejected, right one is accepted (no lookup by the virtual "login" field).
        $this->actingAs($admin)->post('/user/confirm-password', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->actingAs($admin)->post('/user/confirm-password', ['password' => 'Password@123'])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post('/user/two-factor-authentication')->assertSessionHasNoErrors();
        $this->assertNotNull($admin->fresh()->two_factor_secret);
    }
}
