<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * ProductModel — produk + join kategori + gambar utama,
 * lengkap dengan pencarian/filter dan angka ringkasan dashboard.
 */
class ProductModel extends Model
{
    public const LOW_STOCK = 5;   // "rak tipis": 1..5
    public const PER_PAGE  = 8;
    public const STATUSES  = ['tersedia', 'tidak_tersedia'];

    protected $table         = 'products';
    protected $primaryKey    = 'id_product';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['id_category', 'name', 'slug', 'description', 'price', 'stock', 'status'];

    /**
     * Siapkan query daftar. Filter: q (nama), kategori (id), stok (rendah|habis), status.
     * Dipakai berantai: $model->listing($f)->paginate(8).
     */
    public function listing(array $f = []): static
    {
        $cover = '(SELECT pi.image FROM product_images pi WHERE pi.id_product = products.id_product '
               . 'ORDER BY pi.is_primary DESC, pi.id_image ASC LIMIT 1) AS cover';

        $this->select("products.*, categories.name AS category_name, categories.slug AS category_slug, $cover", false)
            ->join('categories', 'categories.id_category = products.id_category');

        if (! empty($f['q'])) {
            $this->like('products.name', $f['q']);
        }
        if (! empty($f['kategori'])) {
            $this->where('products.id_category', (int) $f['kategori']);
        }
        if (($f['stok'] ?? '') === 'rendah') {
            $this->where('products.stock >', 0)->where('products.stock <=', self::LOW_STOCK);
        } elseif (($f['stok'] ?? '') === 'habis') {
            $this->where('products.stock', 0);
        }
        if (in_array($f['status'] ?? '', self::STATUSES, true)) {
            $this->where('products.status', $f['status']);
        }

        return $this->orderBy('products.id_product', 'DESC');
    }

    /** Satu produk + nama kategori (untuk halaman ubah). */
    public function detail(int $id): ?array
    {
        return $this->select('products.*, categories.name AS category_name')
            ->join('categories', 'categories.id_category = products.id_category')
            ->where('products.id_product', $id)->first();
    }

    /** Angka kartu dashboard. */
    public function summary(): array
    {
        $low = self::LOW_STOCK;
        $row = $this->db->query(
            "SELECT COUNT(*) AS produk,
                    COALESCE(SUM(status = 'tersedia'), 0) AS tersedia,
                    COALESCE(SUM(status = 'tidak_tersedia'), 0) AS tidak_tersedia,
                    COALESCE(SUM(stock > 0 AND stock <= $low), 0) AS stok_rendah,
                    COALESCE(SUM(stock = 0), 0) AS habis
             FROM products"
        )->getRowArray();
        $row = array_map('intval', $row);
        $row['kategori'] = $this->db->table('categories')->countAllResults();

        return $row;
    }

    /** Daftar "perlu restock": stok <= 5 (termasuk habis), paling tipis dulu. */
    public function needRestock(int $limit = 8): array
    {
        return $this->select('products.id_product, products.name, products.stock, categories.name AS category_name')
            ->join('categories', 'categories.id_category = products.id_category')
            ->where('products.stock <=', self::LOW_STOCK)
            ->orderBy('products.stock')->orderBy('products.name')
            ->findAll($limit);
    }

    /** Produk untuk katalog publik: hanya yang berstatus tersedia. */
    public function forCatalog(?string $categoryName = null): array
    {
        $this->listing(['status' => 'tersedia']);
        if ($categoryName) {
            $this->where('categories.name', $categoryName);
        }

        return $this->findAll();
    }
}
