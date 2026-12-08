<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProductModel;

/**
 * HomeController — halaman publik ShopEase (landing, katalog, tentang, kontak).
 * Katalog & kategori kini dibaca dari DB (ProductModel/CategoryModel); papan "terlaris" di beranda masih contoh statis karena belum ada data penjualan.
 */
class HomeController extends BaseController
{
    /** Kategori dari DB + jumlah produk tersedia; glyph/tagline tetap hiasan tampilan. */
    private function categories(): array
    {
        $glyphs = ['Fashion' => '✦', 'Elektronik' => '⚡', 'Olahraga' => '◎'];
        $out    = [];
        foreach ((new CategoryModel())->withCounts() as $c) {
            $out[] = [
                'id'      => $c['id_category'],
                'name'    => $c['name'],
                'tagline' => $c['description'] ?: 'Pilihan dari lorong ' . $c['name'],
                'glyph'   => $glyphs[$c['name']] ?? '◇',
                'total'   => (int) $c['total'],
            ];
        }

        return $out;
    }

    /** Baris produk DB → bentuk yang dipakai partial product_card. */
    private function catalogRows(?string $category = null): array
    {
        $tones  = ['Fashion' => 'blue', 'Elektronik' => 'tomato', 'Olahraga' => 'mint'];
        $glyphs = ['Fashion' => '✦', 'Elektronik' => '⚡', 'Olahraga' => '◎'];

        return array_map(static fn ($r) => [
            'id'       => (int) $r['id_product'],
            'name'     => $r['name'],
            'category' => $r['category_name'],
            'price'    => (int) $r['price'],
            'stock'    => (int) $r['stock'],
            'image'    => $r['cover'],
            'glyph'    => $glyphs[$r['category_name']] ?? '◇',
            'tone'     => $tones[$r['category_name']] ?? 'yolk',
        ], (new ProductModel())->forCatalog($category));
    }

    private function products(): array
    {
        return [
            ['id' => 1, 'name' => 'Wireless Headphone', 'category' => 'Elektronik', 'price' => 299000, 'stock' => 20, 'sold' => 128, 'glyph' => '🎧', 'tone' => 'tomato', 'date' => '2026-11-12'],
            ['id' => 2, 'name' => 'Sneakers Casual',    'category' => 'Fashion',    'price' => 350000, 'stock' => 15, 'sold' => 96,  'glyph' => '👟', 'tone' => 'blue',   'date' => '2026-11-10'],
            ['id' => 3, 'name' => 'Smart Watch',        'category' => 'Elektronik', 'price' => 450000, 'stock' => 10, 'sold' => 154, 'glyph' => '⌚', 'tone' => 'yolk',   'date' => '2026-11-08'],
            ['id' => 4, 'name' => 'Tote Bag Kanvas',    'category' => 'Fashion',  'price' => 89000,  'stock' => 40, 'sold' => 210, 'glyph' => '👜', 'tone' => 'mint',   'date' => '2026-11-14'],
            ['id' => 5, 'name' => 'Jaket Denim',        'category' => 'Fashion',    'price' => 275000, 'stock' => 8,  'sold' => 61,  'glyph' => '🧥', 'tone' => 'blue',   'date' => '2026-11-15'],
            ['id' => 6, 'name' => 'Kacamata Retro',     'category' => 'Fashion',  'price' => 129000, 'stock' => 0,  'sold' => 77,  'glyph' => '🕶️', 'tone' => 'tomato', 'date' => '2026-11-02'],
        ];
    }

    public function index()
    {
        $products = $this->products();

        $newest = $this->catalogRows();   // dari DB, id terbesar dulu

        $bestSeller = $products;
        usort($bestSeller, static fn ($a, $b) => $b['sold'] <=> $a['sold']);

        return view('frontend/home', [
            'title'      => 'ShopEase — Belanja Tanpa Ribet',
            'active'     => 'home',
            'promos'     => [
                'Gratis ongkir min. belanja Rp150.000',
                'Diskon 20% kategori Elektronik',
                'Bayar di tempat (COD) tersedia',
                'Voucher EASE10 untuk pembeli baru',
            ],
            'categories' => $this->categories(),
            'newest'     => array_slice($newest, 0, 4),
            'bestSeller' => array_slice($bestSeller, 0, 3),
        ]);
    }

    public function catalog()
    {
        $category = $this->request->getGet('category');
        $products = $this->catalogRows($category ?: null);

        return view('frontend/catalog', [
            'title'      => 'Katalog — ShopEase',
            'active'     => 'catalog',
            'categories' => $this->categories(),
            'products'   => $products,
            'current'    => $category,
        ]);
    }

    public function about()
    {
        return view('frontend/about', ['title' => 'Tentang — ShopEase', 'active' => 'about']);
    }

    public function contact()
    {
        return view('frontend/contact', ['title' => 'Kontak — ShopEase', 'active' => 'contact']);
    }
}
