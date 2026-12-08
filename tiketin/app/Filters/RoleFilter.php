<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * RBAC (FR-006). Pemakaian: 'role:super_admin,organizer'. Dipasang setelah 'auth'.
 * Kepemilikan data (acara milik organizer, acara tugas officer) dicek di controller/model.
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session('user');
        if (! $user) {
            return redirect()->to(site_url('login'));
        }
        if (! in_array($user['role'], (array) $arguments, true)) {
            return service('response')->setStatusCode(403)
                ->setBody(view('errors/forbidden', ['required' => (array) $arguments]));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
