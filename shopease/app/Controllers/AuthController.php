<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * AuthController — daftar, masuk, keluar (PRD FR-001 s.d. FR-003).
 */
class AuthController extends BaseController
{
    private const MAX_ATTEMPTS = 5; // percobaan masuk per menit per IP

    public function loginForm(): string
    {
        return view('auth/login', ['title' => 'Masuk — ShopEase', 'active' => 'login']);
    }

    public function login(): RedirectResponse
    {
        // Rem kecepatan: cegah tebak sandi beruntun.
        $key = 'masuk-' . md5($this->request->getIPAddress());
        if (service('throttler')->check($key, self::MAX_ATTEMPTS, MINUTE) === false) {
            return redirect()->back()->withInput()
                ->with('error', 'Terlalu banyak percobaan. Tunggu sekitar satu menit lalu coba lagi.');
        }

        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required',
        ];
        $messages = [
            'email'    => ['required' => 'Email wajib diisi.', 'valid_email' => 'Format email tidak valid.'],
            'password' => ['required' => 'Kata sandi wajib diisi.'],
        ];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $users = new UserModel();
        $user  = $users->attempt((string) $this->request->getPost('email'), (string) $this->request->getPost('password'));

        // Pesan sama untuk email tak terdaftar maupun sandi salah (tidak membocorkan data).
        if ($user === null) {
            return redirect()->back()->withInput()->with('error', 'Email atau kata sandi tidak cocok.');
        }

        if ((int) $user['is_active'] !== 1) {
            return redirect()->back()->withInput()->with('error', 'Akun Anda sedang dibekukan. Hubungi admin ShopEase.');
        }

        $users->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);

        $session = session();
        $session->regenerate(true); // cegah session fixation
        $session->set('user', UserModel::sessionPayload($user));

        $target = $session->get('intended') ?? home_for($user['role']);
        $session->remove('intended');

        return redirect()->to($target)->with('success', 'Selamat datang kembali, ' . $user['name'] . '!');
    }

    public function registerForm(): string
    {
        return view('auth/register', ['title' => 'Daftar Anggota — ShopEase', 'active' => 'register']);
    }

    public function register(): RedirectResponse
    {
        $rules = [
            'name'             => 'required|min_length[3]|max_length[100]',
            'email'            => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'phone'            => 'permit_empty|regex_match[/^(\+62|0)8[0-9]{7,12}$/]',
            'password'         => 'required|min_length[8]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]',
            'password_confirm' => 'required|matches[password]',
            'agree'            => 'required',
        ];
        $messages = [
            'name'             => ['required' => 'Nama wajib diisi.', 'min_length' => 'Nama minimal 3 huruf.', 'max_length' => 'Nama terlalu panjang.'],
            'email'            => ['required' => 'Email wajib diisi.', 'valid_email' => 'Format email tidak valid.', 'is_unique' => 'Email ini sudah terdaftar. Silakan masuk.', 'max_length' => 'Email terlalu panjang.'],
            'phone'            => ['regex_match' => 'Nomor HP harus diawali 08 atau +628, 9–14 digit.'],
            'password'         => ['required' => 'Kata sandi wajib diisi.', 'min_length' => 'Kata sandi minimal 8 karakter.', 'max_length' => 'Kata sandi maksimal 72 karakter.', 'regex_match' => 'Kata sandi harus berisi huruf dan angka.'],
            'password_confirm' => ['required' => 'Ulangi kata sandi.', 'matches' => 'Konfirmasi kata sandi tidak sama.'],
            'agree'            => ['required' => 'Centang persetujuan syarat anggota.'],
        ];

        // Normalisasi dulu agar is_unique tidak tertipu huruf besar/spasi.
        $post          = $this->request->getPost(['name', 'email', 'phone', 'password', 'password_confirm', 'agree']);
        $post['email'] = strtolower(trim((string) $post['email']));
        $post['name']  = trim((string) $post['name']);

        if (! $this->validateData($post, $rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        (new UserModel())->insert([
            'name'      => $post['name'],
            'email'     => $post['email'],
            'phone'     => $post['phone'] ?: null,
            'password'  => $post['password'], // di-hash oleh UserModel::hashPassword
            'role'      => 'customer',        // peran tidak pernah diambil dari form
            'is_active' => 1,
        ]);

        return redirect()->to('/masuk')->withInput()
            ->with('success', 'Kartu anggota sudah dicetak! Silakan masuk dengan email ' . $post['email'] . '.');
    }

    public function logout(): RedirectResponse
    {
        $session = session();
        $session->remove(['user', 'intended']);
        $session->regenerate(true);

        return redirect()->to('/masuk')->with('success', 'Anda sudah keluar. Sampai jumpa lagi!');
    }
}
