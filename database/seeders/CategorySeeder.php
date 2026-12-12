<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed initial master categories for facility reports and lost & found items.
     */
    public function run(): void
    {
        $categories = [
            // Kategori Fasilitas
            [
                'name' => 'Kelistrikan & Pencahayaan',
                'type' => Category::TYPE_FASILITAS,
                'description' => 'Lampu mati, stop kontak rusak, panel listrik, atau indikasi korsleting.',
            ],
            [
                'name' => 'AC & Ventilasi',
                'type' => Category::TYPE_FASILITAS,
                'description' => 'Pendingin ruangan tidak dingin, kebocoran AC, exhaust fan, atau kipas angin.',
            ],
            [
                'name' => 'Jaringan & Multimedia',
                'type' => Category::TYPE_FASILITAS,
                'description' => 'Wi-Fi kampus, proyektor, layar LCD, kabel HDMI, atau sistem audio ruang kuliah.',
            ],
            [
                'name' => 'Sanitasi & Plambing',
                'type' => Category::TYPE_FASILITAS,
                'description' => 'Keran air bocor, toilet tersumbat, wastafel rusak, atau saluran pembuangan.',
            ],
            [
                'name' => 'Mebel & Struktur Bangunan',
                'type' => Category::TYPE_FASILITAS,
                'description' => 'Kursi/meja kuliah patah, pintu atau kunci rusak, plafon bocor, dan kaca retak.',
            ],
            [
                'name' => 'Kebersihan & Lingkungan',
                'type' => Category::TYPE_FASILITAS,
                'description' => 'Penumpukan sampah, area kurang bersih, atau kerusakan fasilitas taman kampus.',
            ],

            // Kategori Barang (Lost & Found)
            [
                'name' => 'Elektronik & Gadget',
                'type' => Category::TYPE_BARANG,
                'description' => 'Ponsel, laptop, charger, flashdisk, earphone, atau power bank.',
            ],
            [
                'name' => 'Dompet & Kartu Identitas',
                'type' => Category::TYPE_BARANG,
                'description' => 'KTM, KTP, SIM, STNK, dompet, atau kartu akses ruangan kampus.',
            ],
            [
                'name' => 'Tas & Pakaian',
                'type' => Category::TYPE_BARANG,
                'description' => 'Ransel, tas laptop, jaket, jas almamater, topi, atau payung.',
            ],
            [
                'name' => 'Kunci & Aksesoris',
                'type' => Category::TYPE_BARANG,
                'description' => 'Kunci motor/mobil, kunci kos, kacamata, jam tangan, atau perhiasan.',
            ],
            [
                'name' => 'Buku & Alat Tulis',
                'type' => Category::TYPE_BARANG,
                'description' => 'Buku cetak, buku catatan kuliah, kalkulator ilmiah, atau tempat pensil.',
            ],
            [
                'name' => 'Lainnya',
                'type' => Category::TYPE_BARANG,
                'description' => 'Barang pribadi lainnya di luar kategori yang tersedia.',
            ],
        ];

        foreach ($categories as $category) {
            Category::query()->firstOrCreate(
                [
                    'name' => $category['name'],
                    'type' => $category['type'],
                ],
                [
                    'description' => $category['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}
