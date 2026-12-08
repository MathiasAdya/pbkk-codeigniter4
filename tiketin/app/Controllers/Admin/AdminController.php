<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventModel;

/** Dasar controller panel: otorisasi kepemilikan acara (organizer hanya acaranya sendiri). */
abstract class AdminController extends BaseController
{
    protected function ownedEvent(int $id): array
    {
        $event = (new EventModel())->withDeleted()->withSummary()->where('events.id', $id)->first();
        if ($event === null) {
            throw $this->notFound('Acara tidak ditemukan.');
        }
        $me = $this->user();
        if ($me['role'] === 'organizer' && (int) $event['organizer_id'] !== $me['id']) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Acara tidak ditemukan.');
        }

        return $event;
    }

    protected function canManageEvent(int $organizerId): bool
    {
        $me = $this->user();

        return $me['role'] === 'super_admin' || $organizerId === $me['id'];
    }
}
