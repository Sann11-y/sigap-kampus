<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Seeder 7 akun demo netral lintas 4 peran (idempoten via firstOrCreate). */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'identity_number' => '19000001',
                'name' => 'Superadmin SIGAP Kampus',
                'email' => 'superadmin@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_SUPERADMIN,
                'reporter_type' => null,
                'phone_number' => '081100000001',
                'is_active' => true,
            ],
            [
                'identity_number' => '19000002',
                'name' => 'Admin Sarpras Kampus',
                'email' => 'admin@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_ADMIN,
                'reporter_type' => null,
                'phone_number' => '081200000002',
                'is_active' => true,
            ],
            [
                'identity_number' => '19000003',
                'name' => 'Budi Santoso (Teknisi)',
                'email' => 'petugas@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_PETUGAS,
                'reporter_type' => null,
                'phone_number' => '081300000003',
                'is_active' => true,
            ],
            [
                'identity_number' => '19000004',
                'name' => 'Andi Pratama (Teknisi)',
                'email' => 'petugas2@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_PETUGAS,
                'reporter_type' => null,
                'phone_number' => '081300000004',
                'is_active' => true,
            ],
            [
                'identity_number' => '21000001',
                'name' => 'Raka Wijaya',
                'email' => 'mahasiswa@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_PELAPOR,
                'reporter_type' => User::REPORTER_MAHASISWA,
                'phone_number' => '085600000005',
                'is_active' => true,
            ],
            [
                'identity_number' => '21000002',
                'name' => 'Nadia Kusuma',
                'email' => 'mahasiswa2@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_PELAPOR,
                'reporter_type' => User::REPORTER_MAHASISWA,
                'phone_number' => '085600000006',
                'is_active' => true,
            ],
            [
                'identity_number' => '0400000101',
                'name' => 'Dr. Hendra Gunawan, M.Kom.',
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
