<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table          = 'events';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['organizer_id', 'category_id', 'event_name', 'slug', 'description', 'poster',
        'event_date', 'start_time', 'end_time', 'venue', 'city', 'address', 'status'];

    /**
     * Query dasar acara + kategori + penyelenggara + ringkasan tiket.
     * Harga mulai & sisa tiket dihitung dari kategori tiket yang aktif.
     */
    public function withSummary(): self
    {
        return $this->select("events.*, event_categories.category_name, event_categories.slug AS category_slug,
                users.name AS organizer_name,
                (SELECT MIN(tc.price) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.status = 'active' AND tc.deleted_at IS NULL) AS price_from,
                (SELECT COALESCE(SUM(tc.quota - tc.reserved_qty - tc.sold_qty), 0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.status = 'active' AND tc.deleted_at IS NULL) AS available,
                (SELECT COALESCE(SUM(tc.sold_qty), 0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL) AS sold", false)
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id');
    }

    /** Katalog publik: hanya acara terbit yang belum lewat, dengan pencarian & filter (FR-016, FR-017). */
    public function catalog(array $f): self
    {
        $this->withSummary()->where('events.status', 'published')->where('events.event_date >=', date('Y-m-d'));

        if (($q = trim($f['q'] ?? '')) !== '') {
            $this->groupStart()->like('events.event_name', $q)->orLike('events.venue', $q)
                ->orLike('events.city', $q)->groupEnd();
        }
        if (! empty($f['category'])) {
            $this->where('event_categories.slug', $f['category']);
        }
        if (! empty($f['from'])) {
            $this->where('events.event_date >=', $f['from']);
        }
        if (! empty($f['to'])) {
            $this->where('events.event_date <=', $f['to']);
        }

        return match ($f['sort'] ?? '') {
            'popular' => $this->orderBy('sold', 'DESC'),
            'cheap'   => $this->orderBy('price_from', 'ASC'),
            default   => $this->orderBy('events.event_date', 'ASC'),
        };
    }

    /** Membatasi query ke acara milik organizer (admin melihat semua). */
    public function scopedTo(array $user): self
    {
        if ($user['role'] === 'organizer') {
            $this->where('events.organizer_id', $user['id']);
        }

        return $this;
    }

    /** Daftar acara yang boleh diakses user untuk check-in / laporan. */
    public function accessibleFor(array $user): array
    {
        $this->select('events.id, events.event_name, events.event_date, events.venue')->orderBy('events.event_date', 'DESC');

        if ($user['role'] === 'organizer') {
            $this->where('events.organizer_id', $user['id']);
        } elseif ($user['role'] === 'officer') {
            $this->join('event_officers eo', 'eo.event_id = events.id')->where('eo.officer_id', $user['id']);
        }

        return $this->where('events.status !=', 'draft')->findAll();
    }

    public function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        helper('text');
        $base = url_title(convert_accented_characters($name), '-', true) ?: 'acara';
        $slug = $base;
        for ($i = 2; ; $i++) {
            $q = $this->withDeleted()->where('slug', $slug);
            if ($ignoreId) {
                $q->where('id !=', $ignoreId);
            }
            if ($q->countAllResults() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i;
        }
    }
}
