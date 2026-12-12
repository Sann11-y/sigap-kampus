<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Seed initial master campus locations.
     */
    public function run(): void
    {
        $locations = [
            ['building_name' => 'Gedung A (Rektorat)', 'floor' => 'Lantai 1', 'room_name' => 'Lobi Utama & Resepsionis'],
            ['building_name' => 'Gedung A (Rektorat)', 'floor' => 'Lantai 2', 'room_name' => 'Ruang Rapat Senat'],
            ['building_name' => 'Gedung B (Fakultas Teknik & Informatika)', 'floor' => 'Lantai 1', 'room_name' => 'Ruang Kuliah B101'],
            ['building_name' => 'Gedung B (Fakultas Teknik & Informatika)', 'floor' => 'Lantai 2', 'room_name' => 'Laboratorium Komputer 1'],
            ['building_name' => 'Gedung B (Fakultas Teknik & Informatika)', 'floor' => 'Lantai 3', 'room_name' => 'Laboratorium Jaringan & Keamanan'],
            ['building_name' => 'Gedung C (Fakultas Ekonomi & Bisnis)', 'floor' => 'Lantai 1', 'room_name' => 'Auditorium Kampus'],
            ['building_name' => 'Gedung C (Fakultas Ekonomi & Bisnis)', 'floor' => 'Lantai 2', 'room_name' => 'Ruang Kuliah C204'],
            ['building_name' => 'Perpustakaan Pusat', 'floor' => 'Lantai 1', 'room_name' => 'Area Baca & Loker Mahasiswa'],
            ['building_name' => 'Masjid Kampus', 'floor' => 'Lantai 1', 'room_name' => 'Area Wudhu & Serambi'],
            ['building_name' => 'Area Umum', 'floor' => 'Lantai Dasar', 'room_name' => 'Kantin Pusat & Parkiran Utama'],
        ];

        foreach ($locations as $location) {
            Location::query()->firstOrCreate(
                $location,
                ['is_active' => true]
            );
        }
    }
}
