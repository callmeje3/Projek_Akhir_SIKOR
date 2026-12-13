<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_user_with_hashed_password(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('users.store'), $this->validUserData());

        $response->assertRedirect(route('users.index'));
        $user = User::query()->where('email', 'new-user@sikor.test')->firstOrFail();
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertSame('user', $user->role);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'module' => 'user',
            'action' => 'created',
        ]);
    }

    public function test_admin_can_update_role_and_status_of_another_user(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $response = $this->actingAs($admin)->put(route('users.update', $user), $this->validUserData([
            'name' => 'Pengguna Diubah',
            'email' => $user->email,
            'password' => '',
            'password_confirmation' => '',
            'role' => 'admin',
            'is_active' => '0',
        ]));

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Pengguna Diubah',
            'role' => 'admin',
            'is_active' => false,
        ]);
    }

    public function test_admin_can_reset_another_users_password(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $response = $this->actingAs($admin)->put(route('users.update', $user), $this->validUserData([
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
            'role' => 'user',
            'is_active' => '1',
        ]));

        $response->assertRedirect(route('users.index'));
        $this->assertTrue(Hash::check('new-password123', $user->fresh()->password));
    }

    public function test_admin_cannot_demote_its_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->put(route('users.update', $admin), $this->validUserData([
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => '',
            'password_confirmation' => '',
            'role' => 'user',
            'is_active' => '1',
        ]));

        $response->assertSessionHasErrors(['role' => 'Akun admin tidak dapat menurunkan role atau menonaktifkan dirinya sendiri.']);
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_admin_cannot_deactivate_its_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->put(route('users.update', $admin), $this->validUserData([
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => '',
            'password_confirmation' => '',
            'role' => 'admin',
            'is_active' => '0',
        ]));

        $response->assertSessionHasErrors(['role' => 'Akun admin tidak dapat menurunkan role atau menonaktifkan dirinya sendiri.']);
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_deactivate_another_user_without_deleting_it(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $response = $this->actingAs($admin)->delete(route('users.destroy', $user));

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'module' => 'user',
            'action' => 'deactivated',
        ]);
    }

    public function test_admin_can_reactivate_inactive_user(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->inactive()->create();

        $response = $this->actingAs($admin)->patch(route('users.reactivate', $user));

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'module' => 'user',
            'action' => 'reactivated',
        ]);
    }

    public function test_admin_sees_user_summary_on_index(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->inactive()->create();

        $response = $this->actingAs($admin)->get(route('users.index'));

        $response->assertOk()
            ->assertSee('Total pengguna')
            ->assertSee('Nonaktif')
            ->assertSee('Aktifkan');
    }

    /**
     * @return array<string, string|bool>
     */
    private function validUserData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Pengguna Baru',
            'email' => 'new-user@sikor.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
            'is_active' => true,
        ], $overrides);
    }
}
