<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * ProductImageModel — gambar produk. Aturan "tepat satu gambar utama
 * per produk (selama punya gambar)" dijaga di sini, bukan di controller.
 */
class ProductImageModel extends Model
{
    protected $table         = 'product_images';
    protected $primaryKey    = 'id_image';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected $allowedFields = ['id_product', 'image', 'is_primary'];

    public function ofProduct(int $idProduct): array
    {
        return $this->where('id_product', $idProduct)->orderBy('is_primary', 'DESC')->orderBy('id_image')->findAll();
    }

    /** Jadikan satu gambar sebagai utama, sisanya dilepas. Mengembalikan false bila gambar bukan milik produk. */
    public function makePrimary(int $idProduct, int $idImage): bool
    {
        $target = $this->where(['id_image' => $idImage, 'id_product' => $idProduct])->first();
        if ($target === null) {
            return false;
        }

        $this->db->transStart();
        $this->builder()->where('id_product', $idProduct)->update(['is_primary' => 0]);
        $this->builder()->where('id_image', $idImage)->update(['is_primary' => 1]);
        $this->db->transComplete();

        return $this->db->transStatus();
    }

    /** Bila produk punya gambar tapi tak ada yang utama, angkat gambar tertua. */
    public function ensurePrimary(int $idProduct): void
    {
        $hasPrimary = $this->where(['id_product' => $idProduct, 'is_primary' => 1])->countAllResults() > 0;
        if ($hasPrimary) {
            return;
        }
        $first = $this->where('id_product', $idProduct)->orderBy('id_image')->first();
        if ($first !== null) {
            $this->builder()->where('id_image', $first['id_image'])->update(['is_primary' => 1]);
        }
    }
}
