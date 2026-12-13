<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_category_is_created(): void
    {
        $user = User::factory()->bendahara()->create();

        $response = $this->actingAs($user)->post(route('categories.store'), $this->validCategoryData());

        $response->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('categories', [
            'name' => 'Donasi Kegiatan',
            'type' => 'income',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'module' => 'category',
            'action' => 'created',
        ]);
    }

    public function test_duplicate_category_name_and_type_are_rejected(): void
    {
        $user = User::factory()->admin()->create();
        Category::factory()->income()->create(['name' => 'Donasi Kegiatan']);

        $response = $this->actingAs($user)->post(route('categories.store'), $this->validCategoryData());

        $response->assertSessionHasErrors(['name' => 'Nama kategori sudah digunakan untuk jenis tersebut.']);
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_same_category_name_is_allowed_for_a_different_type(): void
    {
        $user = User::factory()->admin()->create();
        Category::factory()->income()->create(['name' => 'Operasional']);

        $response = $this->actingAs($user)->post(route('categories.store'), $this->validCategoryData([
            'name' => 'Operasional',
            'type' => 'expense',
        ]));

        $response->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('categories', [
            'name' => 'Operasional',
            'type' => 'expense',
        ]);
    }

    public function test_unused_category_can_be_deleted(): void
    {
        $user = User::factory()->admin()->create();
        $category = Category::factory()->income()->create();

        $response = $this->actingAs($user)->delete(route('categories.destroy', $category));

        $response->assertRedirect(route('categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'module' => 'category',
            'action' => 'deleted',
        ]);
    }

    public function test_category_with_transactions_cannot_be_deleted(): void
    {
        $user = User::factory()->admin()->create();
        $category = Category::factory()->income()->create();
        Transaction::factory()->create([
            'transaction_number' => 'TRX-IN-20260101-0002',
            'type' => 'income',
            'category_id' => $category->id,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->delete(route('categories.destroy', $category));

        $response->assertSessionHasErrors(['category' => 'Kategori yang sudah dipakai transaksi tidak dapat dihapus.']);
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_category_type_cannot_change_after_a_transaction_uses_it(): void
    {
        $user = User::factory()->admin()->create();
        $category = Category::factory()->income()->create();
        Transaction::factory()->create([
            'transaction_number' => 'TRX-IN-20260101-0003',
            'type' => 'income',
            'category_id' => $category->id,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->put(route('categories.update', $category), $this->validCategoryData([
            'name' => $category->name,
            'type' => 'expense',
        ]));

        $response->assertSessionHasErrors(['type' => 'Jenis kategori tidak dapat diubah setelah dipakai transaksi.']);
        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'type' => 'income',
        ]);
    }

    /**
     * @return array<string, bool|string>
     */
    private function validCategoryData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Donasi Kegiatan',
            'type' => 'income',
            'description' => 'Donasi kegiatan organisasi.',
            'is_active' => true,
        ], $overrides);
    }
}
