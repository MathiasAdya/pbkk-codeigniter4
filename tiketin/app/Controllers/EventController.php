<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;

/** Katalog & detail acara untuk pelanggan (FR-016, FR-017, FR-026). */
class EventController extends BaseController
{
    public function index(): string
    {
        $f = [
            'q'        => (string) $this->request->getGet('q'),
            'category' => (string) $this->request->getGet('category'),
            'from'     => (string) $this->request->getGet('from'),
            'to'       => (string) $this->request->getGet('to'),
            'sort'     => (string) $this->request->getGet('sort'),
        ];
        foreach (['from', 'to'] as $k) {
            if ($f[$k] !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$k])) {
                $f[$k] = '';
            }
        }
        $model = new EventModel();

        return view('events/index', [
            'title'      => 'Jelajahi Acara',
            'events'     => $model->catalog($f)->paginate(9),
            'pager'      => $model->pager,
            'filters'    => $f,
            'categories' => (new EventCategoryModel())->orderBy('category_name')->findAll(),
        ]);
    }

    public function show(string $slug): string
    {
        $event = (new EventModel())->withSummary()->where('events.slug', $slug)->first();
        $user  = $this->user();
        $isOwner = $user && ($user['role'] === 'super_admin' || ($user['role'] === 'organizer' && (int) $event['organizer_id'] === $user['id']));

        // Draf/arsip hanya bisa dipratinjau pengelolanya.
        if ($event === null || ($event['status'] !== 'published' && ! $isOwner)) {
            throw $this->notFound('Acara tidak ditemukan.');
        }

        return view('events/show', [
            'title'   => $event['event_name'],
            'event'   => $event,
            'tickets' => (new TicketCategoryModel())->forEvent((int) $event['id'], true),
            'past'    => $event['event_date'] < date('Y-m-d'),
        ]);
    }
}
