<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategoriesSeeder extends Seeder
{
    /**
     * Kategori bawaan sesuai docs/DATABASE.md (seksi 6).
     */
    public function run(): void
    {
        $categories = [
            // income
            ['name' => 'Iuran Anggota', 'type' => 'income', 'description' => 'Iuran rutin bulanan anggota organisasi'],
            ['name' => 'Sumbangan', 'type' => 'income', 'description' => 'Donasi dari alumni atau pihak eksternal'],
            ['name' => 'Dana Bantuan', 'type' => 'income', 'description' => 'Bantuan dari fakultas/instansi'],
            ['name' => 'Pendapatan Kegiatan', 'type' => 'income', 'description' => 'Hasil kegiatan seperti seminar atau bazar'],
            // expense
            ['name' => 'Konsumsi', 'type' => 'expense', 'description' => 'Konsumsi rapat dan kegiatan'],
            ['name' => 'Transportasi', 'type' => 'expense', 'description' => 'Biaya perjalanan kegiatan'],
            ['name' => 'Perlengkapan', 'type' => 'expense', 'description' => 'Alat dan bahan perlengkapan'],
            ['name' => 'Operasional', 'type' => 'expense', 'description' => 'Biaya operasional harian organisasi'],
            ['name' => 'Dokumentasi', 'type' => 'expense', 'description' => 'Biaya dokumentasi dan cetak materi'],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(
                ['name' => $category['name'], 'type' => $category['type']],
                $category
            );
        }
    }
}
