<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * MemberController — area "Kartu Anggota" untuk semua pengguna yang sudah masuk.
 */
class MemberController extends BaseController
{
    public function card(): string
    {
        $user = (new UserModel())->find(current_user()['id']);

        return view('member/card', [
            'title'  => 'Kartu Anggota — ShopEase',
            'active' => 'card',
            'member' => $user,
        ]);
    }

    public function updateProfile(): RedirectResponse
    {
        $rules = [
            'name'  => 'required|min_length[3]|max_length[100]',
            'phone' => 'permit_empty|regex_match[/^(\+62|0)8[0-9]{7,12}$/]',
        ];
        $messages = [
            'name'  => ['required' => 'Nama wajib diisi.', 'min_length' => 'Nama minimal 3 huruf.', 'max_length' => 'Nama terlalu panjang.'],
            'phone' => ['regex_match' => 'Nomor HP harus diawali 08 atau +628, 9–14 digit.'],
        ];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $id = current_user()['id'];
        (new UserModel())->update($id, [
            'name'  => trim((string) $this->request->getPost('name')),
            'phone' => $this->request->getPost('phone') ?: null,
        ]);

        return redirect()->to('/kartu')->with('success', 'Data kartu diperbarui.');
    }

    public function changePassword(): RedirectResponse
    {
        $rules = [
            'current_password' => 'required',
            'new_password'     => 'required|min_length[8]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]|differs[current_password]',
            'new_confirm'      => 'required|matches[new_password]',
        ];
        $messages = [
            'current_password' => ['required' => 'Masukkan kata sandi lama.'],
            'new_password'     => ['required' => 'Kata sandi baru wajib diisi.', 'min_length' => 'Kata sandi baru minimal 8 karakter.', 'max_length' => 'Kata sandi baru maksimal 72 karakter.', 'regex_match' => 'Kata sandi baru harus berisi huruf dan angka.', 'differs' => 'Kata sandi baru harus berbeda dari yang lama.'],
            'new_confirm'      => ['required' => 'Ulangi kata sandi baru.', 'matches' => 'Konfirmasi kata sandi baru tidak sama.'],
        ];
        if (! $this->validate($rules, $messages)) {
            return redirect()->to('/kartu#sandi')->with('errors', $this->validator->getErrors());
        }

        $users = new UserModel();
        $user  = $users->find(current_user()['id']);
        if (! password_verify((string) $this->request->getPost('current_password'), $user['password_hash'])) {
            return redirect()->to('/kartu#sandi')->with('errors', ['current_password' => 'Kata sandi lama salah.']);
        }

        $users->update($user['id'], ['password' => $this->request->getPost('new_password')]);
        session()->regenerate(true);

        return redirect()->to('/kartu')->with('success', 'Kata sandi berhasil diganti.');
    }
}
