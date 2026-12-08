<?php

namespace App\Models;

use CodeIgniter\Model;

class EventCategoryModel extends Model
{
    protected $table          = 'event_categories';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['category_name', 'slug', 'icon', 'description'];

    /** Kategori beserta jumlah acara yang terbit. */
    public function withEventCount(): array
    {
        return $this->select("event_categories.*, COUNT(CASE WHEN events.status = 'published' AND events.deleted_at IS NULL THEN 1 END) AS event_count", false)
            ->join('events', 'events.category_id = event_categories.id', 'left')
            ->groupBy('event_categories.id')->orderBy('event_categories.category_name')->findAll();
    }
}
