<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_activity_logs(): void
    {
        $admin = User::factory()->admin()->create();
        ActivityLog::factory()->create([
            'user_id' => $admin->id,
            'module' => 'member',
            'action' => 'updated',
            'description' => 'Data anggota diperbarui.',
        ]);

        $response = $this->actingAs($admin)->get(route('activity-logs.index'));

        $response->assertOk()
            ->assertSee('Log aktivitas')
            ->assertSee('Data anggota diperbarui.')
            ->assertSee($admin->name);
    }

    public function test_bendahara_cannot_view_activity_logs(): void
    {
        $bendahara = User::factory()->bendahara()->create();

        $response = $this->actingAs($bendahara)->get(route('activity-logs.index'));

        $response->assertForbidden();
    }
}
