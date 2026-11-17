<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersSeeder extends Seeder
{
    /**
     * Akun demo aplikasi (lihat README: Akun Demo).
     */
    public function run(): void
    {
        User::query()->create([
            'name' => 'Administrator SIKOR',
            'email' => 'admin@sikor.test',
            'email_verified_at' => now(),
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        User::query()->create([
            'name' => 'Bendahara SIKOR',
            'email' => 'bendahara@sikor.test',
            'email_verified_at' => now(),
            'password' => Hash::make('bendahara123'),
            'role' => 'user',
            'is_active' => true,
        ]);
    }
}
