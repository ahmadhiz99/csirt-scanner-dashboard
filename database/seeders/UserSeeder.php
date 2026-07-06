<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin Utama
        User::create([
            'name' => 'Admin CSIRT',
            'email' => 'admin@csirt.go.id',
            'password' => Hash::make('password123'),
            'email_verified_at' => now(),
        ]);

        // Operator
        User::create([
            'name' => 'Operator Pemantauan',
            'email' => 'operator@csirt.go.id',
            'password' => Hash::make('password123'),
            'email_verified_at' => now(),
        ]);

        // Manajer
        User::create([
            'name' => 'Manajer Keamanan',
            'email' => 'manajer@csirt.go.id',
            'password' => Hash::make('password123'),
            'email_verified_at' => now(),
        ]);

        $this->command->info('✅ 3 user berhasil dibuat!');
    }
}