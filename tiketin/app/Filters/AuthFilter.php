<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Wajib login. Akun dicek ulang ke database pada setiap request, sehingga akun yang
 * dinonaktifkan admin (FR-007) langsung keluar walau session-nya masih ada.
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $current = $session->get('user');

        if (! $current) {
            if ($request->getMethod() === 'GET') {
                $session->set('intended', current_url(true)->__toString());
            }

            return redirect()->to(site_url('login'))->with('warning', 'Silakan masuk terlebih dahulu.');
        }

        $user = (new UserModel())->findWithRole((int) $current['id']);
        if ($user === null || $user['status'] !== 'active') {
            $session->remove('user');
            $session->regenerate(true);

            return redirect()->to(site_url('login'))->with('error', 'Akun Anda tidak aktif. Hubungi admin TIKETIN.');
        }

        $session->set('user', session_payload($user));

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Halaman privat tidak boleh disimpan cache browser (tombol Back setelah logout).
        $response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');

        return $response;
    }
}
