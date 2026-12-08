<?php

namespace App\Controllers\Admin;

use App\Models\ActivityLogModel;
use App\Models\ETicketModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;

/** Ticket Management (PRD 4.3) + daftar e-tiket terbit. */
class TicketController extends AdminController
{
    public function index(int $eventId): string
    {
        $event = $this->ownedEvent($eventId);

        return view('admin/events/tickets', ['title' => 'Kategori Tiket', 'event' => $event,
            'tickets' => (new TicketCategoryModel())->forEvent($eventId)]);
    }

    private function rules(int $minQuota = 1): array
    {
        return [
            'ticket_name'   => ['label' => 'Nama tiket', 'rules' => 'required|min_length[2]|max_length[80]'],
            'price'         => ['label' => 'Harga', 'rules' => 'required|decimal|greater_than_equal_to[0]|less_than_equal_to[100000000]'],
            'quota'         => ['label' => 'Kuota', 'rules' => "required|is_natural_no_zero|greater_than_equal_to[{$minQuota}]|less_than_equal_to[100000]",
                'errors' => ['greater_than_equal_to' => 'Kuota tidak boleh lebih kecil dari tiket yang sudah dipesan/terjual ({param}).']],
            'max_per_order' => ['label' => 'Maks. per pesanan', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[10]'],
            'sale_start'    => ['label' => 'Mulai jual', 'rules' => 'required|valid_date[Y-m-d\TH:i]'],
            'sale_end'      => ['label' => 'Akhir jual', 'rules' => 'required|valid_date[Y-m-d\TH:i]'],
            'status'        => ['label' => 'Status', 'rules' => 'required|in_list[active,inactive]'],
        ];
    }

    private function data(array $event): array
    {
        $p = $this->request->getPost();

        return [
            'event_id'      => $event['id'],
            'ticket_name'   => trim($p['ticket_name']),
            'description'   => trim((string) ($p['description'] ?? '')) ?: null,
            'price'         => $p['price'],
            'quota'         => (int) $p['quota'],
            'max_per_order' => (int) $p['max_per_order'],
            'sale_start'    => str_replace('T', ' ', $p['sale_start']) . ':00',
            'sale_end'      => str_replace('T', ' ', $p['sale_end']) . ':00',
            'status'        => $p['status'],
        ];
    }

    private function periodError(array $d, array $event): ?string
    {
        if ($d['sale_end'] <= $d['sale_start']) {
            return 'Akhir penjualan harus setelah mulai penjualan.';
        }
        if ($d['sale_end'] > $event['event_date'] . ' ' . $event['end_time']) {
            return 'Penjualan harus berakhir sebelum acara selesai.';
        }

        return null;
    }

    public function store(int $eventId)
    {
        $event = $this->ownedEvent($eventId);
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->data($event);
        if ($err = $this->periodError($data, $event)) {
            return redirect()->back()->withInput()->with('errors', ['sale_end' => $err]);
        }
        (new TicketCategoryModel())->insert($data);
        ActivityLogModel::record($this->user()['id'], 'ticket.create', "Menambah tiket {$data['ticket_name']} ({$event['event_name']})");

        return redirect()->back()->with('success', 'Kategori tiket ditambahkan.');
    }

    public function update(int $id)
    {
        $model  = new TicketCategoryModel();
        $ticket = $model->find($id) ?? throw $this->notFound();
        $event  = $this->ownedEvent((int) $ticket['event_id']);
        if (! $this->validate($this->rules(max(1, (int) $ticket['reserved_qty'] + (int) $ticket['sold_qty'])))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('editing', $id);
        }
        $data = $this->data($event);
        if ($err = $this->periodError($data, $event)) {
            return redirect()->back()->withInput()->with('errors', ['sale_end' => $err])->with('editing', $id);
        }
        // Harga baru hanya berlaku untuk pesanan baru: booking lama menyimpan snapshot harga.
        $model->update($id, $data);
        ActivityLogModel::record($this->user()['id'], 'ticket.update', "Mengubah tiket {$data['ticket_name']} ({$event['event_name']})");

        return redirect()->back()->with('success', 'Kategori tiket diperbarui.');
    }

    public function delete(int $id)
    {
        $model  = new TicketCategoryModel();
        $ticket = $model->find($id) ?? throw $this->notFound();
        $this->ownedEvent((int) $ticket['event_id']);
        if (db_connect()->table('booking_items')->where('ticket_category_id', $id)->countAllResults() > 0) {
            $model->update($id, ['status' => 'inactive']);

            return redirect()->back()->with('success', 'Tiket sudah pernah dipesan, jadi dinonaktifkan (tidak dihapus).');
        }
        $model->delete($id);

        return redirect()->back()->with('success', 'Kategori tiket dihapus.');
    }

    /** Daftar e-tiket terbit (PRD 9.3 E-Tickets). */
    public function issued(): string
    {
        $me    = $this->user();
        $model = (new ETicketModel())->full();
        if ($me['role'] === 'organizer') {
            $model->where('events.organizer_id', $me['id']);
        }
        $q = trim((string) $this->request->getGet('q'));
        if ($q !== '') {
            $model->groupStart()->like('e_tickets.ticket_code', $q)->orLike('e_tickets.attendee_name', $q)
                ->orLike('bookings.booking_code', $q)->groupEnd();
        }
        if ($s = $this->request->getGet('status')) {
            $model->where('e_tickets.status', $s);
        }
        $tickets = $model->orderBy('e_tickets.id', 'DESC')->paginate(15);

        return view('admin/tickets', ['title' => 'E-Tiket Terbit', 'tickets' => $tickets, 'pager' => $model->pager,
            'q' => $q, 'status' => (string) $s]);
    }
}
