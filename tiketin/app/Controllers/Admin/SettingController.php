<?php

namespace App\Controllers\Admin;

use App\Models\ActivityLogModel;
use App\Models\SettingModel;

/** Settings (PRD 9.3): konfigurasi aplikasi + log aktivitas (audit). */
class SettingController extends AdminController
{
    public function index(): string
    {
        return view('admin/settings', ['title' => 'Pengaturan', 'settings' => (new SettingModel())->all()]);
    }

    public function update()
    {
        $rules = [
            'app_name'                => ['label' => 'Nama aplikasi', 'rules' => 'required|max_length[50]'],
            'admin_fee'               => ['label' => 'Biaya admin', 'rules' => 'required|is_natural|less_than_equal_to[100000]'],
            'payment_timeout_minutes' => ['label' => 'Batas waktu bayar', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[1440]'],
            'support_email'           => ['label' => 'Email bantuan', 'rules' => 'required|valid_email'],
            'bank_account'            => ['label' => 'Rekening transfer', 'rules' => 'required|max_length[120]'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        (new SettingModel())->put(array_intersect_key($this->request->getPost(), $rules));
        ActivityLogModel::record($this->user()['id'], 'settings.update', 'Memperbarui pengaturan aplikasi');

        return redirect()->back()->with('success', 'Pengaturan disimpan. Berlaku untuk pemesanan berikutnya.');
    }

    public function activity(): string
    {
        $model = (new ActivityLogModel())->select('activity_logs.*, users.name')->join('users', 'users.id = activity_logs.user_id', 'left');
        if ($a = $this->request->getGet('q')) {
            $model->groupStart()->like('activity', $a)->orLike('description', $a)->orLike('users.name', $a)->groupEnd();
        }

        return view('admin/activity', ['title' => 'Log Aktivitas', 'logs' => $model->orderBy('activity_logs.id', 'DESC')->paginate(25),
            'pager' => $model->pager, 'q' => (string) $a]);
    }
}
