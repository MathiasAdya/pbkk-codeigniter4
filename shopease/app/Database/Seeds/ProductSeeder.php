<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Data awal etalase: 3 kategori + 12 produk dengan stok beragam (ada yang 0 dan <= 5).
 * Gambar contoh dibuat sendiri (PNG polos) di app/Database/Seeds/images,
 * lalu disalin dengan nama acak ke public/uploads/products.
 */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');
        $cat = [];
        foreach ([
            'Fashion'    => 'Jaket, sepatu, dan pakaian harian.',
            'Elektronik' => 'Gadget, audio, dan perangkat pintar.',
            'Olahraga'   => 'Perlengkapan latihan dan aktivitas luar ruang.',
        ] as $name => $desc) {
            $row = $this->db->table('categories')->where('name', $name)->get()->getRowArray();
            if ($row === null) {
                $this->db->table('categories')->insert([
                    'name' => $name, 'slug' => url_title($name, '-', true), 'description' => $desc,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $cat[$name] = $this->db->insertID();
            } else {
                $cat[$name] = $row['id_category'];
            }
        }

        // [kategori, nama, harga, stok, status, berkas gambar, deskripsi]
        $products = [
            ['Fashion', 'Jaket Denim', 275000, 8, 'tersedia', 'jaket-denim', 'Jaket denim washed, potongan longgar.'],
            ['Fashion', 'Sneakers Casual', 350000, 15, 'tersedia', 'sneakers', 'Sepatu kasual sol karet untuk harian.'],
            ['Fashion', 'Kaos Polos Katun', 79000, 3, 'tersedia', 'kaos-polos', 'Katun combed 30s, adem dan tidak mudah melar.'],
            ['Fashion', 'Topi Baseball', 65000, 0, 'tersedia', 'topi', 'Topi dengan strap belakang yang bisa diatur.'],
            ['Elektronik', 'Wireless Headphone', 299000, 20, 'tersedia', 'headphone', 'Headphone bluetooth, baterai 30 jam.'],
            ['Elektronik', 'Smart Watch', 450000, 10, 'tersedia', 'smartwatch', 'Jam pintar dengan pemantau detak jantung.'],
            ['Elektronik', 'Power Bank 10000 mAh', 185000, 5, 'tersedia', 'powerbank', 'Power bank slim dengan dua port USB.'],
            ['Elektronik', 'Speaker Bluetooth Mini', 220000, 0, 'tidak_tersedia', 'speaker', 'Speaker saku tahan percikan air.'],
            ['Elektronik', 'Webcam Full HD', 325000, 12, 'tidak_tersedia', 'webcam', 'Webcam 1080p dengan mikrofon bawaan.'],
            ['Olahraga', 'Matras Yoga', 120000, 18, 'tersedia', 'matras', 'Matras anti selip tebal 6 mm.'],
            ['Olahraga', 'Botol Minum 750 ml', 55000, 2, 'tersedia', 'botol', 'Botol tritan bebas BPA dengan tali jinjing.'],
            ['Olahraga', 'Raket Badminton', 240000, 7, 'tersedia', 'raket', 'Raket karbon ringan, sudah termasuk tas.'],
        ];

        $dir = FCPATH . 'uploads/products/';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        foreach ($products as [$catName, $name, $price, $stock, $status, $img, $desc]) {
            if ($this->db->table('products')->where('name', $name)->countAllResults() > 0) {
                continue;
            }
            $this->db->table('products')->insert([
                'id_category' => $cat[$catName], 'name' => $name, 'slug' => 'tmp-' . uniqid(),
                'description' => $desc, 'price' => $price, 'stock' => $stock, 'status' => $status,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $id = $this->db->insertID();
            // slug unik = nama-{id}
            $this->db->table('products')->where('id_product', $id)->update(['slug' => url_title($name, '-', true) . '-' . $id]);

            $file = bin2hex(random_bytes(12)) . '.png';
            copy(__DIR__ . '/images/' . $img . '.png', $dir . $file);
            $this->db->table('product_images')->insert([
                'id_product' => $id, 'image' => $file, 'is_primary' => 1, 'created_at' => $now,
            ]);
        }
    }
}
