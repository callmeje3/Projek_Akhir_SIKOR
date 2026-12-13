<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Category;
use App\Models\Member;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class MemberControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_member_is_created_and_activity_is_recorded(): void
    {
        $user = User::factory()->bendahara()->create();

        $response = $this->actingAs($user)->post(route('members.store'), $this->validMemberData());

        $response->assertRedirect(route('members.index'));
        $this->assertDatabaseHas('members', [
            'full_name' => 'Siti Rahma',
            'nim' => '2100112233',
            'position' => 'Sekretaris',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'module' => 'member',
            'action' => 'created',
        ]);
    }

    public function test_duplicate_nim_is_rejected_with_a_clear_message(): void
    {
        $user = User::factory()->admin()->create();
        Member::factory()->create(['nim' => '2100112233']);

        $response = $this->actingAs($user)->post(route('members.store'), $this->validMemberData());

        $response->assertSessionHasErrors(['nim' => 'NIM sudah digunakan.']);
        $this->assertDatabaseCount('members', 1);
    }

    public function test_invalid_phone_format_is_rejected(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this->actingAs($user)->post(route('members.store'), $this->validMemberData([
            'phone' => 'telepon-rumah',
        ]));

        $response->assertSessionHasErrors(['phone' => 'Format nomor telepon tidak valid.']);
        $this->assertDatabaseCount('members', 0);
    }

    public function test_member_can_be_updated_without_rejecting_its_own_nim(): void
    {
        $user = User::factory()->admin()->create();
        $member = Member::factory()->create(['nim' => '2100112233']);

        $response = $this->actingAs($user)->put(route('members.update', $member), $this->validMemberData([
            'full_name' => 'Siti Rahma Baru',
            'nim' => '2100112233',
        ]));

        $response->assertRedirect(route('members.index'));
        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'full_name' => 'Siti Rahma Baru',
            'nim' => '2100112233',
        ]);
    }

    public function test_member_with_transactions_is_deactivated_instead_of_deleted(): void
    {
        $user = User::factory()->admin()->create();
        $member = Member::factory()->create(['status' => 'active']);
        $category = Category::factory()->income()->create();

        Transaction::factory()->create([
            'transaction_number' => 'TRX-IN-20260101-0001',
            'type' => 'income',
            'category_id' => $category->id,
            'member_id' => $member->id,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->delete(route('members.destroy', $member));

        $response->assertRedirect(route('members.index'));
        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'status' => 'inactive',
        ]);
    }

    public function test_member_search_and_status_filter_limit_the_results(): void
    {
        $user = User::factory()->bendahara()->create();
        $matchingMember = Member::factory()->create([
            'full_name' => 'Dewi Pertiwi',
            'status' => 'active',
        ]);
        Member::factory()->create([
            'full_name' => 'Dewi Lestari',
            'status' => 'inactive',
        ]);

        $response = $this->actingAs($user)->get(route('members.index', [
            'search' => 'Pertiwi',
            'status' => 'active',
        ]));

        $response->assertOk()
            ->assertSee($matchingMember->full_name)
            ->assertDontSee('Dewi Lestari');
    }

    public function test_member_list_has_multiple_pages_when_results_exceed_page_size(): void
    {
        $user = User::factory()->bendahara()->create();
        Member::factory()->count(11)->create();

        $response = $this->actingAs($user)->get(route('members.index', ['page' => 2]));

        $response->assertOk()->assertViewHas('members', function (LengthAwarePaginator $members): bool {
            return $members->currentPage() === 2 && $members->lastPage() === 2;
        });
    }

    /**
     * @return array<string, string>
     */
    private function validMemberData(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Siti Rahma',
            'nim' => '2100112233',
            'phone' => '08123456789',
            'position' => 'Sekretaris',
            'join_date' => '2025-01-15',
            'status' => 'active',
        ], $overrides);
    }
}
