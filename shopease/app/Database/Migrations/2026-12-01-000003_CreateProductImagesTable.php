<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tabel product_images: satu produk boleh punya banyak gambar, satu di antaranya
 * ditandai is_primary. Baris ikut terhapus bila produknya dihapus (CASCADE).
 */
class CreateProductImagesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id_image'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_product' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'image'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'is_primary' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id_image');
        $this->forge->addKey('id_product');
        $this->forge->addForeignKey('id_product', 'products', 'id_product', 'CASCADE', 'CASCADE');
        $this->forge->createTable('product_images');
    }

    public function down(): void
    {
        $this->forge->dropTable('product_images');
    }
}
