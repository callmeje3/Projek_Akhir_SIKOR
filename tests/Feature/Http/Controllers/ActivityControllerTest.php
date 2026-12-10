<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Activity;
use App\Models\ActivityDocument;
use App\Models\Category;
use App\Models\Member;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActivityControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_t_g01_tambah_kegiatan_tersimpan_dengan_status_planned(): void
    {
        $user = User::factory()->bendahara()->create();

        $response = $this->actingAs($user)->post(route('activities.store'), $this->validData());

        $activity = Activity::query()->firstOrFail();

        $response->assertRedirect(route('activities.show', $activity));
        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'name' => 'Seminar Kepemimpinan',
            'status' => 'planned',
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'module' => 'activity',
            'action' => 'created',
        ]);
    }

    public function test_kegiatan_dengan_tanggal_selesai_sebelum_mulai_ditolak(): void
    {
        $user = User::factory()->bendahara()->create();

        $this->actingAs($user)
            ->post(route('activities.store'), $this->validData([
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-09',
            ]))
            ->assertSessionHasErrors([
                'end_date' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            ]);

        $this->assertDatabaseCount('activities', 0);
    }

    public function test_status_kegiatan_di_luar_pilihan_ditolak(): void
    {
        $user = User::factory()->bendahara()->create();

        $this->actingAs($user)
            ->post(route('activities.store'), $this->validData(['status' => 'archived']))
            ->assertSessionHasErrors([
                'status' => 'Status kegiatan tidak valid.',
            ]);

        $this->assertDatabaseCount('activities', 0);

        $activity = Activity::factory()->for($user)->create(['status' => 'planned']);

        $this->actingAs($user)
            ->put(route('activities.update', $activity), $this->validData(['status' => 'archived']))
            ->assertSessionHasErrors([
                'status' => 'Status kegiatan tidak valid.',
            ]);

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'status' => 'planned',
        ]);
    }

    public function test_kegiatan_dapat_diubah_dan_mencatat_activity_log(): void
    {
        $user = User::factory()->bendahara()->create();
        $activity = Activity::factory()->for($user)->create(['status' => 'planned']);

        $response = $this->actingAs($user)->put(route('activities.update', $activity), $this->validData([
            'name' => 'Seminar Kepemimpinan Nasional',
            'status' => 'ongoing',
        ]));

        $response->assertRedirect(route('activities.show', $activity));
        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'name' => 'Seminar Kepemimpinan Nasional',
            'status' => 'ongoing',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'module' => 'activity',
            'action' => 'updated',
        ]);
    }

    public function test_keempat_status_kegiatan_dapat_disimpan(): void
    {
        $user = User::factory()->bendahara()->create();
        $statuses = ['planned', 'ongoing', 'completed', 'cancelled'];

        foreach ($statuses as $status) {
            $this->actingAs($user)
                ->post(route('activities.store'), $this->validData([
                    'name' => 'Kegiatan '.$status,
                    'status' => $status,
                ]))
                ->assertRedirect();
        }

        $this->assertDatabaseCount('activities', 4);

        foreach ($statuses as $status) {
            $this->assertDatabaseHas('activities', [
                'name' => 'Kegiatan '.$status,
                'status' => $status,
            ]);
        }
    }

    public function test_status_kegiatan_dapat_diedit_ke_setiap_status(): void
    {
        $user = User::factory()->bendahara()->create();
        $activity = Activity::factory()->for($user)->create(['status' => 'planned']);

        foreach (['planned', 'ongoing', 'completed', 'cancelled'] as $status) {
            $this->actingAs($user)
                ->put(route('activities.update', $activity), $this->validData([
                    'name' => $activity->name,
                    'status' => $status,
                ]))
                ->assertRedirect(route('activities.show', $activity));

            $this->assertDatabaseHas('activities', [
                'id' => $activity->id,
                'status' => $status,
            ]);
        }
    }

    public function test_t_g02_upload_foto_dan_dokumen_tersimpan_di_storage_dan_tabel(): void
    {
        Storage::fake('public');

        $user = User::factory()->bendahara()->create();
        $activity = Activity::factory()->for($user)->create();

        $photo = UploadedFile::fake()->create('foto-kegiatan.jpg', 300, 'image/jpeg');
        $document = UploadedFile::fake()->create('laporan-kegiatan.pdf', 500, 'application/pdf');

        $this->actingAs($user)
            ->post(route('activities.documents.store', $activity), [
                'type' => 'photo',
                'title' => 'Foto kegiatan',
                'file' => $photo,
            ])
            ->assertRedirect(route('activities.show', $activity));

        $this->actingAs($user)
            ->post(route('activities.documents.store', $activity), [
                'type' => 'document',
                'title' => 'Laporan kegiatan',
                'file' => $document,
            ])
            ->assertRedirect(route('activities.show', $activity));

        $this->assertDatabaseCount('activity_documents', 2);
        $this->assertDatabaseHas('activity_documents', [
            'activity_id' => $activity->id,
            'type' => 'photo',
            'title' => 'Foto kegiatan',
            'uploaded_by' => $user->id,
        ]);
        $this->assertDatabaseHas('activity_documents', [
            'activity_id' => $activity->id,
            'type' => 'document',
            'title' => 'Laporan kegiatan',
            'uploaded_by' => $user->id,
        ]);

        foreach (ActivityDocument::query()->get() as $storedDocument) {
            Storage::disk('public')->assertExists($storedDocument->file_path);
        }

        $this->actingAs($user)
            ->get(route('activities.show', $activity))
            ->assertOk()
            ->assertSee('Foto kegiatan')
            ->assertSee('Laporan kegiatan');
    }

    public function test_upload_dokumentasi_lebih_dari_2_mb_atau_format_salah_ditolak(): void
    {
        Storage::fake('public');

        $user = User::factory()->bendahara()->create();
        $activity = Activity::factory()->for($user)->create();

        $tooLarge = UploadedFile::fake()->create('dokumentasi.pdf', 2049, 'application/pdf');

        $this->actingAs($user)
            ->post(route('activities.documents.store', $activity), [
                'type' => 'document',
                'title' => 'Dokumen besar',
                'file' => $tooLarge,
            ])
            ->assertSessionHasErrors(['file' => 'Ukuran dokumentasi maksimal 2 MB.']);

        $wrongFormat = UploadedFile::fake()->create('catatan.txt', 10, 'text/plain');

        $this->actingAs($user)
            ->post(route('activities.documents.store', $activity), [
                'type' => 'document',
                'title' => 'Catatan',
                'file' => $wrongFormat,
            ])
            ->assertSessionHasErrors(['file' => 'Dokumentasi harus berformat jpg, png, webp, atau pdf.']);

        $this->assertDatabaseCount('activity_documents', 0);
    }

    public function test_pemilik_dokumen_dan_admin_dapat_menghapus_dokumentasi(): void
    {
        Storage::fake('public');

        $owner = User::factory()->bendahara()->create();
        $otherUser = User::factory()->bendahara()->create();
        $admin = User::factory()->admin()->create();
        $activity = Activity::factory()->for($owner)->create();

        $document = $this->createStoredDocument($activity, $owner);
        $otherDocument = $this->createStoredDocument($activity, $owner);

        $this->actingAs($otherUser)
            ->delete(route('activities.documents.destroy', [$activity, $document]))
            ->assertForbidden();

        $this->assertDatabaseHas('activity_documents', ['id' => $document->id]);

        $this->actingAs($owner)
            ->delete(route('activities.documents.destroy', [$activity, $document]))
            ->assertRedirect(route('activities.show', $activity));

        $this->assertDatabaseMissing('activity_documents', ['id' => $document->id]);
        Storage::disk('public')->assertMissing($document->file_path);

        $this->actingAs($admin)
            ->delete(route('activities.documents.destroy', [$activity, $otherDocument]))
            ->assertRedirect(route('activities.show', $activity));

        $this->assertDatabaseMissing('activity_documents', ['id' => $otherDocument->id]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'module' => 'activity',
            'action' => 'deleted',
        ]);
    }

    public function test_t_g03_hapus_kegiatan_dengan_transaksi_aktif_ditolak(): void
    {
        $user = User::factory()->bendahara()->create();
        $activity = Activity::factory()->for($user)->create();
        $category = Category::factory()->income()->create();
        $member = Member::factory()->create();

        Transaction::factory()->income()->create([
            'category_id' => $category->id,
            'member_id' => $member->id,
            'activity_id' => $activity->id,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->delete(route('activities.destroy', $activity));

        $response->assertRedirect(route('activities.show', $activity));
        $response->assertSessionHas('error', 'Kegiatan tidak dapat dihapus karena masih memiliki transaksi aktif.');
        $this->assertDatabaseHas('activities', ['id' => $activity->id]);
    }

    public function test_t_g04_hapus_kegiatan_tanpa_transaksi_menghapus_dokumentasi(): void
    {
        Storage::fake('public');

        $user = User::factory()->bendahara()->create();
        $activity = Activity::factory()->for($user)->create();
        $document = $this->createStoredDocument($activity, $user);

        $response = $this->actingAs($user)->delete(route('activities.destroy', $activity));

        $response->assertRedirect(route('activities.index'));
        $response->assertSessionHas('success', 'Kegiatan berhasil dihapus.');
        $this->assertDatabaseMissing('activities', ['id' => $activity->id]);
        $this->assertDatabaseMissing('activity_documents', ['id' => $document->id]);
        Storage::disk('public')->assertMissing($document->file_path);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'module' => 'activity',
            'action' => 'deleted',
        ]);
    }

    public function test_kegiatan_dengan_transaksi_dibatalkan_boleh_dihapus_dan_transaksi_kehilangan_relasi(): void
    {
        $user = User::factory()->bendahara()->create();
        $activity = Activity::factory()->for($user)->create();
        $category = Category::factory()->income()->create();

        $transaction = Transaction::factory()->income()->cancelled()->create([
            'category_id' => $category->id,
            'activity_id' => $activity->id,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->delete(route('activities.destroy', $activity))
            ->assertRedirect(route('activities.index'));

        $this->assertDatabaseMissing('activities', ['id' => $activity->id]);
        $this->assertNull($transaction->refresh()->activity_id);
    }

    public function test_t_g05_transaksi_terkait_tampil_di_detail_kegiatan(): void
    {
        $user = User::factory()->bendahara()->create();
        $activity = Activity::factory()->for($user)->create(['name' => 'Bakti Sosial Kampus']);
        $category = Category::factory()->income()->create(['name' => 'Dana Kegiatan']);
        $member = Member::factory()->create(['full_name' => 'Rina Mahasiswa']);

        $transaction = Transaction::factory()->income()->create([
            'category_id' => $category->id,
            'member_id' => $member->id,
            'activity_id' => $activity->id,
            'user_id' => $user->id,
            'amount' => 1_000_000,
            'description' => 'Iuran kegiatan bakti sosial',
        ]);

        $this->actingAs($user)
            ->get(route('activities.show', $activity))
            ->assertOk()
            ->assertSee('Transaksi terkait')
            ->assertSee($transaction->transaction_number)
            ->assertSee('Dana Kegiatan')
            ->assertSee('Rp 1.000.000')
            ->assertSee('Rina Mahasiswa');
    }

    public function test_index_kegiatan_dapat_dicari_dan_difilter_status(): void
    {
        $user = User::factory()->bendahara()->create();

        Activity::factory()->for($user)->create([
            'name' => 'Seminar Literasi Digital',
            'location' => 'Aula Kampus',
            'status' => 'planned',
        ]);
        Activity::factory()->for($user)->create([
            'name' => 'Lomba Debat Mahasiswa',
            'location' => 'Gedung Serba Guna',
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->get(route('activities.index', ['search' => 'literasi']))
            ->assertOk()
            ->assertSee('Seminar Literasi Digital')
            ->assertDontSee('Lomba Debat Mahasiswa');

        $this->actingAs($user)
            ->get(route('activities.index', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('Lomba Debat Mahasiswa')
            ->assertDontSee('Seminar Literasi Digital');
    }

    public function test_label_dan_filter_status_kegiatan_mendukung_empat_status(): void
    {
        $user = User::factory()->bendahara()->create();
        $activities = [
            'planned' => ['name' => 'Agenda Alpha', 'label' => 'Direncanakan'],
            'ongoing' => ['name' => 'Agenda Beta', 'label' => 'Sedang Berlangsung'],
            'completed' => ['name' => 'Agenda Gamma', 'label' => 'Selesai'],
            'cancelled' => ['name' => 'Agenda Delta', 'label' => 'Dibatalkan'],
        ];

        foreach ($activities as $status => $data) {
            Activity::factory()->for($user)->create([
                'name' => $data['name'],
                'status' => $status,
            ]);
        }

        foreach ($activities as $status => $data) {
            $response = $this->actingAs($user)
                ->get(route('activities.index', ['status' => $status]));

            $response->assertOk()
                ->assertSee($data['name'])
                ->assertSee($data['label']);

            foreach ($activities as $otherStatus => $otherData) {
                if ($otherStatus !== $status) {
                    $response->assertDontSee($otherData['name']);
                }
            }
        }

        $activity = Activity::query()->where('status', 'ongoing')->firstOrFail();

        foreach ($activities as $status => $data) {
            $activity->update(['status' => $status]);

            $this->actingAs($user)
                ->get(route('activities.show', $activity))
                ->assertOk()
                ->assertSee($data['label']);
        }
    }

    public function test_halaman_kegiatan_dapat_dibuka_dan_guest_ditolak(): void
    {
        $user = User::factory()->bendahara()->create();
        $activity = Activity::factory()->for($user)->create(['name' => 'Workshop Public Speaking']);

        $this->get(route('activities.index'))->assertRedirect(route('login'));

        $this->actingAs($user)
            ->get(route('activities.create'))
            ->assertOk()
            ->assertSee('Tambah kegiatan');

        $this->actingAs($user)
            ->get(route('activities.edit', $activity))
            ->assertOk()
            ->assertSee('Ubah kegiatan');

        $this->actingAs($user)
            ->get(route('activities.show', $activity))
            ->assertOk()
            ->assertSee('Workshop Public Speaking');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Seminar Kepemimpinan',
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-11',
            'description' => 'Kegiatan pengembangan kepemimpinan mahasiswa.',
            'location' => 'Aula Kampus',
            'status' => 'planned',
        ], $overrides);
    }

    private function createStoredDocument(Activity $activity, User $uploader): ActivityDocument
    {
        $path = "activity-documents/{$activity->id}/dokumentasi-".fake()->unique()->numerify('####').'.jpg';
        Storage::disk('public')->put($path, 'dummy');

        return ActivityDocument::factory()->for($activity)->create([
            'type' => 'photo',
            'file_path' => $path,
            'uploaded_by' => $uploader->id,
        ]);
    }
}
