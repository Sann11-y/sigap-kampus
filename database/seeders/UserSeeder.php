<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed test accounts for all four application roles.
     */
    public function run(): void
    {
        $users = [
            [
                'identity_number' => 'NIP-198001010001',
                'name' => 'Superadmin SIGAP',
                'email' => 'superadmin@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_SUPERADMIN,
                'reporter_type' => null,
                'phone_number' => '081100000001',
                'is_active' => true,
            ],
            [
                'identity_number' => 'NIP-198505120002',
                'name' => 'Admin Sarpras',
                'email' => 'admin@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_ADMIN,
                'reporter_type' => null,
                'phone_number' => '081200000002',
                'is_active' => true,
            ],
            [
                'identity_number' => 'NIP-199003150003',
                'name' => 'Budi Santoso',
                'email' => 'petugas@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_PETUGAS,
                'reporter_type' => null,
                'phone_number' => '081300000003',
                'is_active' => true,
            ],
            [
                'identity_number' => 'NIP-199207200004',
                'name' => 'Rizky Pratama',
                'email' => 'petugas2@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_PETUGAS,
                'reporter_type' => null,
                'phone_number' => '081300000004',
                'is_active' => true,
            ],
            [
                'identity_number' => '220101001',
                'name' => 'Aisyah Putri',
                'email' => 'mahasiswa@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_PELAPOR,
                'reporter_type' => User::REPORTER_MAHASISWA,
                'phone_number' => '085600000005',
                'is_active' => true,
            ],
            [
                'identity_number' => '220101002',
                'name' => 'Dimas Aditya',
                'email' => 'mahasiswa2@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_PELAPOR,
                'reporter_type' => User::REPORTER_MAHASISWA,
                'phone_number' => '085600000006',
                'is_active' => true,
            ],
            [
                'identity_number' => '0415088801',
                'name' => 'Dr. Hendra Wijaya, M.Kom.',
                'email' => 'dosen@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_PELAPOR,
                'reporter_type' => User::REPORTER_DOSEN,
                'phone_number' => '081500000007',
                'is_active' => true,
            ],
        ];

        foreach ($users as $attributes) {
            User::query()->firstOrCreate(
                ['email' => $attributes['email']],
                $attributes
            );
        }
    }
}
