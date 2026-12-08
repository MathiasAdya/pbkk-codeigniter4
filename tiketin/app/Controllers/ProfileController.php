<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\UserModel;

/** Halaman Profile (PRD 9.2): data akun, ubah kata sandi, riwayat aktivitas. */
class ProfileController extends BaseController
{
    public function index(): string
    {
        $me = $this->user();

        return view('account/profile', [
            'title'    => 'Profil Saya',
            'account'  => (new UserModel())->findWithRole($me['id']),
            'activity' => (new ActivityLogModel())->where('user_id', $me['id'])->orderBy('id', 'DESC')->findAll(12),
        ]);
    }

    public function update()
    {
        $rules = [
            'name'  => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[100]'],
            'phone' => ['label' => 'Nomor HP', 'rules' => 'required|regex_match[/^(\+62|62|0)8[0-9]{7,11}$/]'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $me = $this->user();
        (new UserModel())->update($me['id'], ['name' => trim((string) $this->request->getPost('name')), 'phone' => $this->request->getPost('phone')]);
        ActivityLogModel::record($me['id'], 'account.update', 'Memperbarui data akun');

        return redirect()->back()->with('success', 'Data akun diperbarui.');
    }

    public function password()
    {
        $rules = [
            'current_password' => ['label' => 'Kata sandi lama', 'rules' => 'required'],
            'password'         => ['label' => 'Kata sandi baru', 'rules' => 'required|min_length[8]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]',
                'errors' => ['regex_match' => 'Kata sandi harus berisi huruf dan angka.']],
            'password_confirm' => ['label' => 'Konfirmasi', 'rules' => 'required|matches[password]'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        $me    = $this->user();
        $users = new UserModel();
        if (! password_verify((string) $this->request->getPost('current_password'), $users->find($me['id'])['password'])) {
            return redirect()->back()->with('errors', ['current_password' => 'Kata sandi lama salah.']);
        }
        $users->update($me['id'], ['password' => (string) $this->request->getPost('password')]);
        session()->regenerate(true);
        ActivityLogModel::record($me['id'], 'account.password', 'Mengganti kata sandi');

        return redirect()->back()->with('success', 'Kata sandi berhasil diganti.');
    }
}
