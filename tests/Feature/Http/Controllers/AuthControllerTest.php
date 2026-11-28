<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_log_in_and_activity_is_recorded(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin-login@sikor.test',
            'password' => 'password123',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'admin-login@sikor.test',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'login',
            'module' => 'auth',
        ]);
    }

    public function test_bendahara_can_log_in(): void
    {
        $bendahara = User::factory()->bendahara()->create([
            'email' => 'bendahara-login@sikor.test',
            'password' => 'password123',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'bendahara-login@sikor.test',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($bendahara);
    }

    public function test_wrong_password_is_rejected_and_logged_without_authenticating(): void
    {
        User::factory()->create([
            'email' => 'wrong-password@sikor.test',
            'password' => 'password123',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'wrong-password@sikor.test',
            'password' => 'incorrect-password',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Email atau password salah, atau akun sedang nonaktif.']);
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => null,
            'action' => 'login_failed',
            'module' => 'auth',
        ]);
    }

    public function test_unknown_email_is_rejected_with_the_same_generic_message(): void
    {
        $response = $this->post(route('login.store'), [
            'email' => 'unknown@sikor.test',
            'password' => 'incorrect-password',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Email atau password salah, atau akun sedang nonaktif.']);
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => null,
            'action' => 'login_failed',
            'module' => 'auth',
        ]);
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        User::factory()->inactive()->create([
            'email' => 'inactive@sikor.test',
            'password' => 'password123',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'inactive@sikor.test',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Email atau password salah, atau akun sedang nonaktif.']);
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => null,
            'action' => 'login_failed',
            'module' => 'auth',
        ]);
    }

    public function test_unauthenticated_user_is_redirected_from_dashboard(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_inactive_authenticated_user_is_logged_out_from_protected_pages(): void
    {
        $user = User::factory()->inactive()->create();

        $response = $this->actingAs($user)->get(route('members.index'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_logout_ends_the_session_and_guest_state(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['private_value' => 'must be removed'])
            ->post(route('logout'));

        $response->assertRedirect(route('login'))
            ->assertSessionMissing('private_value');
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'logout',
            'module' => 'auth',
        ]);
    }
}
