<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * CategoryModel — "lorong" etalase. Slug dibuat otomatis dari nama
 * lewat callback, jadi controller tidak perlu mengurusnya.
 */
class CategoryModel extends Model
{
    protected $table         = 'categories';
    protected $primaryKey    = 'id_category';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['name', 'slug', 'description'];

    protected $beforeInsert = ['makeSlug'];
    protected $beforeUpdate = ['makeSlug'];

    protected function makeSlug(array $data): array
    {
        if (isset($data['data']['name'])) {
            $data['data']['slug'] = url_title($data['data']['name'], '-', true);
        }

        return $data;
    }

    /** Semua kategori + jumlah produk di tiap kategori (untuk tabel & tolak-hapus). */
    public function withCounts(): array
    {
        return $this->select('categories.*, COUNT(products.id_product) AS total')
            ->join('products', 'products.id_category = categories.id_category', 'left')
            ->groupBy('categories.id_category')
            ->orderBy('categories.name')
            ->findAll();
    }

    public function productCount(int $id): int
    {
        return $this->db->table('products')->where('id_category', $id)->countAllResults();
    }
}
