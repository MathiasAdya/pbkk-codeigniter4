<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketCategoryModel extends Model
{
    protected $table          = 'ticket_categories';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['event_id', 'ticket_name', 'description', 'price', 'quota', 'reserved_qty', 'sold_qty',
        'max_per_order', 'sale_start', 'sale_end', 'status'];

    /** Kategori tiket suatu acara + sisa stok & status penjualan saat ini (FR-023, FR-024). */
    public function forEvent(int $eventId, bool $activeOnly = false): array
    {
        $this->select('ticket_categories.*, (quota - reserved_qty - sold_qty) AS available', false)
            ->where('event_id', $eventId)->orderBy('price', 'ASC');
        if ($activeOnly) {
            $this->where('status', 'active');
        }

        return array_map([self::class, 'withSaleState'], $this->findAll());
    }

    public static function withSaleState(array $t): array
    {
        $now          = date('Y-m-d H:i:s');
        $t['available'] = (int) ($t['available'] ?? ($t['quota'] - $t['reserved_qty'] - $t['sold_qty']));
        $t['sale_state'] = match (true) {
            $t['status'] !== 'active'  => 'inactive',
            $now < $t['sale_start']    => 'upcoming',
            $now > $t['sale_end']      => 'closed',
            $t['available'] <= 0       => 'soldout',
            default                    => 'on_sale',
        };

        return $t;
    }
}
