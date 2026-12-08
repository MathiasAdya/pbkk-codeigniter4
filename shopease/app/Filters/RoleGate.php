<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filter "peran": dipakai bersama "pintu", contoh `['pintu', 'peran:admin,operator']`.
 * Peran yang tidak cocok mendapat halaman 403 — bukan redirect diam-diam —
 * sehingga akses langsung lewat URL tetap ditolak dengan jelas (PRD FR-004).
 */
class RoleGate implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $role    = session('user.role');
        $allowed = (array) $arguments;

        if ($role !== null && in_array($role, $allowed, true)) {
            return null;
        }

        return service('response')
            ->setStatusCode(403)
            ->setBody(view('auth/forbidden', [
                'title'   => '403 — Bukan Lorongmu | ShopEase',
                'role'    => $role,
                'allowed' => $allowed,
            ]));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
