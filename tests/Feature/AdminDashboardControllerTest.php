<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_admin_center_with_summary(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->count(2)->create();
        Member::factory()->count(3)->create();
        Category::factory()->count(2)->create();
        ActivityLog::factory()->create([
            'user_id' => $admin->id,
            'module' => 'user',
            'action' => 'created',
            'description' => 'Pengguna baru ditambahkan.',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.index'));

        $response->assertOk()
            ->assertSee('Pusat Admin')
            ->assertSee('Manajemen pengguna')
            ->assertSee('Log aktivitas terbaru')
            ->assertSee('Pengguna baru ditambahkan.');
    }

    public function test_bendahara_cannot_view_admin_center(): void
    {
        $bendahara = User::factory()->bendahara()->create();

        $this->actingAs($bendahara)->get(route('admin.index'))->assertForbidden();
    }

    public function test_dashboard_can_be_viewed_by_admin_and_bendahara(): void
    {
        $admin = User::factory()->admin()->create();
        $bendahara = User::factory()->bendahara()->create();

        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->actingAs($bendahara)->get(route('dashboard'))->assertOk();
    }
}
