<?php

namespace Tests\Feature\Http\Errors;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_bendahara_receives_a_friendly_forbidden_page_for_admin_routes(): void
    {
        $bendahara = User::factory()->bendahara()->create();

        $response = $this->actingAs($bendahara)->get(route('users.index'));

        $response->assertForbidden()
            ->assertSee('Akses ditolak')
            ->assertSee('Akun Anda tidak memiliki izin');
    }

    public function test_unknown_page_renders_a_friendly_not_found_page(): void
    {
        $response = $this->get('/halaman-tidak-tersedia');

        $response->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Alamat yang Anda buka tidak tersedia');
    }
}
