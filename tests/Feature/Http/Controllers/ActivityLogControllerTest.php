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

    public function test_admin_can_filter_activity_logs_by_module_and_search(): void
    {
        $admin = User::factory()->admin()->create();
        ActivityLog::factory()->create([
            'user_id' => $admin->id,
            'module' => 'member',
            'action' => 'updated',
            'description' => 'Anggota diubah.',
        ]);
        ActivityLog::factory()->create([
            'user_id' => $admin->id,
            'module' => 'auth',
            'action' => 'login',
            'description' => 'Login tercatat.',
        ]);

        $response = $this->actingAs($admin)->get(route('activity-logs.index', [
            'module' => 'member',
            'search' => 'Anggota',
        ]));

        $response->assertOk()
            ->assertSee('Anggota diubah.')
            ->assertDontSee('Login tercatat.');
    }

    public function test_admin_can_filter_activity_logs_by_date_range(): void
    {
        $admin = User::factory()->admin()->create();
        ActivityLog::factory()->create([
            'user_id' => $admin->id,
            'description' => 'Aktivitas lama.',
            'created_at' => now()->subDays(10),
        ]);
        ActivityLog::factory()->create([
            'user_id' => $admin->id,
            'description' => 'Aktivitas hari ini.',
        ]);

        $response = $this->actingAs($admin)->get(route('activity-logs.index', [
            'from' => now()->toDateString(),
            'to' => now()->toDateString(),
        ]));

        $response->assertOk()
            ->assertSee('Aktivitas hari ini.')
            ->assertDontSee('Aktivitas lama.');
    }

    public function test_admin_can_export_filtered_activity_logs_as_csv(): void
    {
        $admin = User::factory()->admin()->create();
        ActivityLog::factory()->create([
            'user_id' => $admin->id,
            'module' => 'member',
            'description' => 'Anggota diubah.',
        ]);
        ActivityLog::factory()->create([
            'user_id' => $admin->id,
            'module' => 'auth',
            'description' => 'Login tercatat.',
        ]);

        $response = $this->actingAs($admin)->get(route('activity-logs.export', ['module' => 'member']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));

        $csv = $response->streamedContent();

        $this->assertStringContainsString('Anggota diubah.', $csv);
        $this->assertStringNotContainsString('Login tercatat.', $csv);
    }

    public function test_bendahara_cannot_export_activity_logs(): void
    {
        $bendahara = User::factory()->bendahara()->create();

        $this->actingAs($bendahara)->get(route('activity-logs.export'))->assertForbidden();
    }
}
