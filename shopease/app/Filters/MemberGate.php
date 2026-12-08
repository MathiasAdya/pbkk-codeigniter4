<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filter "pintu": halaman hanya untuk pengguna yang sudah masuk.
 * - Belum masuk  → simpan URL tujuan, arahkan ke /masuk.
 * - Akun dibekukan/terhapus sejak login → session dihapus, wajib masuk ulang.
 */
class MemberGate implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $user    = $session->get('user');

        if ($user === null) {
            $session->set('intended', current_url());

            return redirect()->to('/masuk')->with('notice', 'Silakan masuk dulu untuk membuka halaman itu.');
        }

        // Validasi ulang ke database: akun bisa dinonaktifkan admin kapan saja.
        $fresh = model(UserModel::class)->find($user['id']);
        if ($fresh === null || (int) $fresh['is_active'] !== 1) {
            $session->remove('user');
            $session->regenerate(true);

            return redirect()->to('/masuk')->with('error', 'Akun Anda sedang tidak aktif. Hubungi admin ShopEase.');
        }

        // Peran bisa berubah; selalu pakai data terbaru.
        $session->set('user', UserModel::sessionPayload($fresh));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Halaman privat tidak boleh di-cache browser (tombol Back setelah keluar).
        $response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');
    }
}
