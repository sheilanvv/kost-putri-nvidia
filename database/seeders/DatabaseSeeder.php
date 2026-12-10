<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admins = [
            [
                'email' => 'nvidiasheila@kostnvidia.com',
                'name' => 'Nvidia Sheila',
                'username' => 'nvidiasheila_admin',
                'no_hp' => '081234567801',
                'password' => Hash::make('admin123'),
            ],
            [
                'email' => 'andranaufal@kostnvidia.com',
                'name' => 'Andra Naufal',
                'username' => 'andranaufal_admin',
                'no_hp' => '081234567802',
                'password' => Hash::make('admin123'),
            ],
            [
                'email' => 'ragishahanny@kostnvidia.com',
                'name' => 'Ragisha Hanny',
                'username' => 'ragishahanny_admin',
                'no_hp' => '081234567803',
                'password' => Hash::make('admin123'),
            ],
        ];

        foreach ($admins as $admin) {
            DB::table('users')->updateOrInsert(
                ['email' => $admin['email']],
                [
                    'name' => $admin['name'],
                    'username' => $admin['username'],
                    'no_hp' => $admin['no_hp'],
                    'role' => 'Admin',
                    'password' => $admin['password'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // Akun Petugas Kost
        DB::table('users')->updateOrInsert(
            ['email' => 'petugasharto@kostnvidia.com'],
            [
                'name' => 'Harto',
                'username' => 'petugasharto',
                'no_hp' => '081234567890',
                'role' => 'Petugas',
                'nomor_kamar' => null,
                'password' => Hash::make('petugas123'),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}