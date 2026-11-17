<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MassAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_kolom_rahasia_tidak_terserialisasi_ke_array_atau_json(): void
    {
        $user = User::factory()->create();

        $array = $user->toArray();

        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);

        $json = json_decode($user->toJson(), true);
        $this->assertArrayNotHasKey('password', $json);
        $this->assertArrayNotHasKey('remember_token', $json);
    }

    public function test_role_default_user_ketika_tidak_ditentukan(): void
    {
        $user = User::create([
            'name' => 'Pengguna Uji',
            'email' => 'uji@sikor.test',
            'password' => 'rahasia123',
        ]);

        $this->assertSame('user', $user->role);
        $this->assertTrue($user->is_active);
    }

    public function test_label_role_admin_dan_bendahara(): void
    {
        $admin = User::factory()->admin()->create();
        $bendahara = User::factory()->bendahara()->create();

        $this->assertSame('Admin', $admin->role_label);
        $this->assertSame('Bendahara', $bendahara->role_label);
        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($bendahara->isAdmin());
    }

    public function test_password_terhashing_saat_mass_assignment(): void
    {
        $user = User::create([
            'name' => 'Pengguna Uji',
            'email' => 'uji2@sikor.test',
            'password' => 'rahasia123',
        ]);

        $this->assertNotSame('rahasia123', $user->password);
        $this->assertStringStartsWith('$2y$', $user->password);
    }
}
