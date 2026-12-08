<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\RoleModel;
use App\Models\UserModel;
use App\Services\MailService;

/** FR-001 s.d. FR-004: registrasi, login, logout, lupa & reset kata sandi. */
class AuthController extends BaseController
{
    private const PASSWORD_RULE = 'required|min_length[8]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]';

    public function login(): string
    {
        return view('auth/login', ['title' => 'Masuk']);
    }

    public function processLogin()
    {
        // Batasi 5 percobaan per menit per kombinasi IP + email (mencegah brute force satu akun
        // tanpa mengunci pengguna lain yang berbagi jaringan yang sama).
        $key = 'login-' . md5($this->request->getIPAddress() . '|' . strtolower(trim((string) $this->request->getPost('email'))));
        if (service('throttler')->check($key, 5, MINUTE) === false) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan masuk. Coba lagi dalam 1 menit.');
        }

        if (! $this->validate(['email' => 'required|valid_email', 'password' => 'required'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $users = new UserModel();
        $user  = $users->attempt((string) $this->request->getPost('email'), (string) $this->request->getPost('password'));
        if ($user === null) {
            return redirect()->back()->withInput()->with('error', 'Email atau kata sandi salah.');
        }
        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Akun Anda dinonaktifkan. Hubungi admin TIKETIN.');
        }

        session()->regenerate(true);   // cegah session fixation
        session()->set('user', session_payload($user));
        $users->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
        ActivityLogModel::record((int) $user['id'], 'auth.login', 'Masuk ke TIKETIN');

        $intended = session('intended');
        session()->remove('intended');

        return redirect()->to($intended ?: home_for($user['role_name']))->with('success', 'Selamat datang, ' . $user['name'] . '!');
    }

    public function register(): string
    {
        return view('auth/register', ['title' => 'Daftar Akun']);
    }

    public function processRegister()
    {
        $rules = [
            'name'             => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[100]'],
            'email'            => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[150]|is_unique[users.email]'],
            'phone'            => ['label' => 'Nomor HP', 'rules' => 'required|regex_match[/^(\+62|62|0)8[0-9]{7,11}$/]'],
            'password'         => ['label' => 'Kata sandi', 'rules' => self::PASSWORD_RULE,
                'errors' => ['regex_match' => 'Kata sandi harus berisi huruf dan angka.']],
            'password_confirm' => ['label' => 'Konfirmasi kata sandi', 'rules' => 'required|matches[password]'],
            'terms'            => ['label' => 'Persetujuan syarat', 'rules' => 'required'],
        ];
        $post          = $this->request->getPost();
        $post['email'] = strtolower(trim((string) ($post['email'] ?? '')));
        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $users = new UserModel();
        $id    = $users->insert([
            'role_id'  => (new RoleModel())->idOf('customer'),   // registrasi publik selalu customer
            'name'     => trim($post['name']),
            'email'    => $post['email'],
            'phone'    => $post['phone'],
            'password' => $post['password'],
            'status'   => 'active',
        ]);
        ActivityLogModel::record((int) $id, 'auth.register', 'Registrasi akun pelanggan');

        return redirect()->to(site_url('login'))->with('success', 'Akun berhasil dibuat. Silakan masuk.');
    }

    public function logout()
    {
        if ($user = session('user')) {
            ActivityLogModel::record($user['id'], 'auth.logout', 'Keluar dari TIKETIN');
        }
        session()->destroy();

        return redirect()->to(site_url('login'))->with('success', 'Anda sudah keluar.');
    }

    public function forgot(): string
    {
        return view('auth/forgot', ['title' => 'Lupa Kata Sandi']);
    }

    public function processForgot()
    {
        if (! $this->validate(['email' => 'required|valid_email'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $user = (new UserModel())->where('email', strtolower(trim((string) $this->request->getPost('email'))))
            ->where('status', 'active')->first();

        if ($user) {
            $token = bin2hex(random_bytes(32));
            db_connect()->table('password_resets')->insert([
                'user_id'    => $user['id'],
                'token_hash' => hash('sha256', $token),     // token asli hanya ada di email
                'expires_at' => date('Y-m-d H:i:s', strtotime('+30 minutes')),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $link = site_url('reset-password/' . $token);
            (new MailService())->send($user['email'], 'Atur ulang kata sandi TIKETIN',
                view('emails/reset', ['name' => $user['name'], 'link' => $link]));
            ActivityLogModel::record((int) $user['id'], 'auth.forgot', 'Meminta tautan reset kata sandi');
        }

        // Pesan sama untuk email terdaftar/tidak (tidak membocorkan data akun).
        return redirect()->to(site_url('login'))->with('success', 'Jika email terdaftar, tautan atur ulang kata sandi sudah dikirim (berlaku 30 menit).');
    }

    public function reset(string $token)
    {
        if ($this->findReset($token) === null) {
            return redirect()->to(site_url('forgot-password'))->with('error', 'Tautan reset tidak valid atau sudah kedaluwarsa.');
        }

        return view('auth/reset', ['title' => 'Atur Ulang Kata Sandi', 'token' => $token]);
    }

    public function processReset()
    {
        $token = (string) $this->request->getPost('token');
        $reset = $this->findReset($token);
        if ($reset === null) {
            return redirect()->to(site_url('forgot-password'))->with('error', 'Tautan reset tidak valid atau sudah kedaluwarsa.');
        }
        $rules = [
            'password'         => ['label' => 'Kata sandi baru', 'rules' => self::PASSWORD_RULE,
                'errors' => ['regex_match' => 'Kata sandi harus berisi huruf dan angka.']],
            'password_confirm' => ['label' => 'Konfirmasi', 'rules' => 'required|matches[password]'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        (new UserModel())->update($reset['user_id'], ['password' => (string) $this->request->getPost('password')]);
        db_connect()->table('password_resets')->where('id', $reset['id'])->update(['used_at' => date('Y-m-d H:i:s')]);
        ActivityLogModel::record((int) $reset['user_id'], 'auth.reset', 'Mengatur ulang kata sandi');

        return redirect()->to(site_url('login'))->with('success', 'Kata sandi berhasil diubah. Silakan masuk.');
    }

    private function findReset(string $token): ?array
    {
        if (! ctype_xdigit($token) || strlen($token) !== 64) {
            return null;
        }

        return db_connect()->table('password_resets')->where('token_hash', hash('sha256', $token))
            ->where('used_at', null)->where('expires_at >', date('Y-m-d H:i:s'))->get()->getRowArray();
    }
}
