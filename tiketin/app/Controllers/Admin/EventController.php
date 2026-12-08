<?php

namespace App\Controllers\Admin;

use App\Models\ActivityLogModel;
use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\UserModel;
use Config\Tiketin;

/** Event Management (PRD 4.2): resource /admin/events. */
class EventController extends AdminController
{
    public function index(): string
    {
        $model = new EventModel();
        $f     = ['q' => (string) $this->request->getGet('q'), 'status' => (string) $this->request->getGet('status')];
        $model->withSummary()->scopedTo($this->user());
        if ($f['status'] === 'deleted') {
            $model->onlyDeleted();
        } elseif ($f['status'] !== '') {
            $model->where('events.status', $f['status']);
        }
        if ($f['q'] !== '') {
            $model->groupStart()->like('events.event_name', $f['q'])->orLike('events.city', $f['q'])->groupEnd();
        }

        return view('admin/events/index', ['title' => 'Kelola Acara', 'events' => $model->orderBy('events.event_date', 'DESC')->paginate(10),
            'pager' => $model->pager, 'filters' => $f]);
    }

    public function new(): string
    {
        return $this->form(null);
    }

    public function edit(int $id): string
    {
        return $this->form($this->ownedEvent($id));
    }

    private function form(?array $event): string
    {
        return view('admin/events/form', [
            'title'      => $event ? 'Ubah Acara' : 'Tambah Acara',
            'event'      => $event,
            'categories' => (new EventCategoryModel())->orderBy('category_name')->findAll(),
            'organizers' => (new UserModel())->organizers(),
        ]);
    }

    public function create()
    {
        return $this->save(null);
    }

    public function update(int $id)
    {
        return $this->save($this->ownedEvent($id));
    }

    private function save(?array $event)
    {
        $cfg   = config(Tiketin::class);
        $rules = [
            'event_name'  => ['label' => 'Nama acara', 'rules' => 'required|min_length[5]|max_length[150]'],
            'category_id' => ['label' => 'Kategori', 'rules' => 'required|is_natural_no_zero|is_not_unique[event_categories.id]'],
            'description' => ['label' => 'Deskripsi', 'rules' => 'required|min_length[20]'],
            'event_date'  => ['label' => 'Tanggal', 'rules' => 'required|valid_date[Y-m-d]'],
            'start_time'  => ['label' => 'Jam mulai', 'rules' => 'required|regex_match[/^\d{2}:\d{2}$/]'],
            'end_time'    => ['label' => 'Jam selesai', 'rules' => 'required|regex_match[/^\d{2}:\d{2}$/]'],
            'venue'       => ['label' => 'Tempat', 'rules' => 'required|max_length[150]'],
            'city'        => ['label' => 'Kota', 'rules' => 'required|max_length[80]'],
            'address'     => ['label' => 'Alamat', 'rules' => 'required|max_length[255]'],
            'status'      => ['label' => 'Status', 'rules' => 'required|in_list[draft,published,archived]'],
        ];
        $poster = $this->request->getFile('poster');
        if ($poster && $poster->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['poster'] = ['label' => 'Poster', 'rules' => 'uploaded[poster]|max_size[poster,' . $cfg->posterMaxKb . ']|is_image[poster]|mime_in[poster,' . implode(',', $cfg->posterMimes) . ']|ext_in[poster,jpg,jpeg,png,webp]'];
        }
        if ($this->user()['role'] === 'super_admin') {
            $rules['organizer_id'] = ['label' => 'Penyelenggara', 'rules' => 'required|is_natural_no_zero|is_not_unique[users.id]'];
        }
        $form = site_url($event ? 'admin/events/' . $event['id'] . '/edit' : 'admin/events/new');
        if (! $this->validate($rules)) {
            return redirect()->to($form)->withInput()->with('errors', $this->validator->getErrors());
        }
        if ($this->request->getPost('end_time') <= $this->request->getPost('start_time')) {
            return redirect()->to($form)->withInput()->with('errors', ['end_time' => 'Jam selesai harus setelah jam mulai.']);
        }
        if (! $event && $this->request->getPost('event_date') < date('Y-m-d')) {
            return redirect()->to($form)->withInput()->with('errors', ['event_date' => 'Tanggal acara tidak boleh di masa lalu.']);
        }

        $data = array_intersect_key($this->request->getPost(), array_flip(['event_name', 'category_id', 'description', 'event_date',
            'start_time', 'end_time', 'venue', 'city', 'address', 'status']));
        $data['organizer_id'] = $this->user()['role'] === 'super_admin'
            ? (int) $this->request->getPost('organizer_id') : ($event['organizer_id'] ?? $this->user()['id']);
        $model        = new EventModel();
        $data['slug'] = $model->uniqueSlug($data['event_name'], $event['id'] ?? null);

        if (isset($rules['poster'])) {
            // Nama acak + ekstensi dari MIME hasil deteksi server, bukan dari nama file pengguna.
            $name = bin2hex(random_bytes(12)) . '.' . $poster->guessExtension();
            $poster->move(FCPATH . 'uploads/posters', $name);
            $data['poster'] = $name;
            if (! empty($event['poster']) && is_file(FCPATH . 'uploads/posters/' . $event['poster'])) {
                @unlink(FCPATH . 'uploads/posters/' . $event['poster']);
            }
        }

        if ($event) {
            $model->update($event['id'], $data);
            $id = $event['id'];
        } else {
            $id = $model->insert($data);
        }
        ActivityLogModel::record($this->user()['id'], $event ? 'event.update' : 'event.create', ($event ? 'Mengubah' : 'Membuat') . ' acara ' . $data['event_name']);

        return redirect()->to(site_url('admin/events/' . $id . '/tickets'))
            ->with('success', $event ? 'Acara diperbarui.' : 'Acara dibuat. Lanjutkan dengan menambahkan kategori tiket.');
    }

    /** DELETE: diarsipkan bila sudah ada transaksi, dihapus (soft delete) bila belum (FR-010). */
    public function delete(int $id)
    {
        $event = $this->ownedEvent($id);
        $model = new EventModel();
        $used  = db_connect()->table('bookings')->where('event_id', $id)->countAllResults();
        if ($used > 0) {
            $model->update($id, ['status' => 'archived']);
            $msg = 'Acara sudah memiliki ' . $used . ' pemesanan, sehingga diarsipkan (tidak dihapus) agar histori transaksi tetap utuh.';
        } else {
            $model->delete($id);
            $msg = 'Acara dihapus. Data masih bisa dipulihkan dari filter "Terhapus".';
        }
        ActivityLogModel::record($this->user()['id'], 'event.delete', $msg . ' (' . $event['event_name'] . ')');

        return redirect()->to(site_url('admin/events'))->with('success', $msg);
    }

    public function restore(int $id)
    {
        $this->ownedEvent($id);
        (new EventModel())->withDeleted()->update($id, ['deleted_at' => null, 'status' => 'draft']);

        return redirect()->to(site_url('admin/events'))->with('success', 'Acara dipulihkan sebagai draf.');
    }

    /** Penugasan Ticket Officer ke acara (tabel event_officers). */
    public function officers(int $id): string
    {
        $event    = $this->ownedEvent($id);
        $assigned = array_map('intval', array_column(db_connect()->table('event_officers')->where('event_id', $id)->get()->getResultArray(), 'officer_id'));

        return view('admin/events/officers', ['title' => 'Petugas Acara', 'event' => $event,
            'officers' => (new UserModel())->officers(), 'assigned' => $assigned]);
    }

    public function saveOfficers(int $id)
    {
        $event = $this->ownedEvent($id);
        $valid = array_map('intval', array_column((new UserModel())->officers(), 'id'));
        $pick  = array_values(array_intersect(array_map('intval', (array) $this->request->getPost('officers')), $valid));
        $db    = db_connect();
        $db->transStart();
        $db->table('event_officers')->where('event_id', $id)->delete();
        foreach ($pick as $oid) {
            $db->table('event_officers')->insert(['event_id' => $id, 'officer_id' => $oid, 'assigned_at' => date('Y-m-d H:i:s')]);
        }
        $db->transComplete();
        ActivityLogModel::record($this->user()['id'], 'event.officers', 'Menugaskan ' . count($pick) . ' petugas ke ' . $event['event_name']);

        return redirect()->back()->with('success', 'Penugasan petugas disimpan.');
    }
}
