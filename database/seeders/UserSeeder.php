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
                'identity_number' => '19250671',
                'name' => 'Said Hasan Nasrallah',
                'email' => 'superadmin@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_SUPERADMIN,
                'reporter_type' => null,
                'phone_number' => '081100000001',
                'is_active' => true,
            ],
            [
                'identity_number' => '19251001',
                'name' => 'Hon Zie Kaori',
                'email' => 'admin@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_ADMIN,
                'reporter_type' => null,
                'phone_number' => '081200000002',
                'is_active' => true,
            ],
            [
                'identity_number' => '199003150003',
                'name' => 'Mayjen Fuad',
                'email' => 'petugas@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_PETUGAS,
                'reporter_type' => null,
                'phone_number' => '081300000003',
                'is_active' => true,
            ],
            [
                'identity_number' => '19250936',
                'name' => 'Shabryan Khaylani',
                'email' => 'petugas2@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_PETUGAS,
                'reporter_type' => null,
                'phone_number' => '081300000004',
                'is_active' => true,
            ],
            [
                'identity_number' => '19250729',
                'name' => 'Tata Dwi Tama Putra',
                'email' => 'mahasiswa@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_PELAPOR,
                'reporter_type' => User::REPORTER_MAHASISWA,
                'phone_number' => '085600000005',
                'is_active' => true,
            ],
            [
                'identity_number' => '19250707',
                'name' => 'Sheren Putri Toisuta',
                'email' => 'mahasiswa2@sigap.kampus.ac.id',
                'password' => 'Sigap2026!',
                'role' => User::ROLE_PELAPOR,
                'reporter_type' => User::REPORTER_MAHASISWA,
                'phone_number' => '085600000006',
                'is_active' => true,
            ],
            [
                'identity_number' => '0415088801',
                'name' => 'Gibray Rakabumen S.Pg, M.Bg',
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
