<?php

namespace App\Controllers;

use App\Models\ProductModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * StaffController — "Dapur" ShopEase: panel internal admin & operator.
 * /dapur          → admin, operator (ringkasan)
 * /dapur/anggota  → admin saja (kelola akun)
 */
class StaffController extends BaseController
{
    public function index(): string
    {
        $users    = new UserModel();
        $products = new ProductModel();

        $counts = ['customer' => 0, 'admin' => 0, 'operator' => 0];
        foreach ($users->select('role, COUNT(*) AS total')->groupBy('role')->findAll() as $row) {
            $counts[$row['role']] = (int) $row['total'];
        }

        return view('staff/index', [
            'title'    => 'Dapur — ShopEase',
            'active'   => 'staff',
            'counts'   => $counts,
            'inactive' => $users->where('is_active', 0)->countAllResults(),
            'rak'      => $products->summary(),
            'restock'  => $products->needRestock(),
            'sub'      => 'ringkasan',
            'latest'   => $users->select('name, email, role, created_at')->orderBy('id', 'DESC')->findAll(5),
        ]);
    }

    public function members(): string
    {
        $role  = $this->request->getGet('peran');
        $users = new UserModel();
        if (in_array($role, UserModel::ROLES, true)) {
            $users->where('role', $role);
        }

        return view('staff/members', [
            'title'   => 'Kelola Anggota — Dapur ShopEase',
            'active'  => 'staff',
            'members' => $users->orderBy('id')->findAll(),
            'filter'  => $role,
            'sub'     => 'anggota',
        ]);
    }

    public function toggle(int $id): RedirectResponse
    {
        $users  = new UserModel();
        $target = $users->find($id);

        if ($target === null) {
            return redirect()->to('/dapur/anggota')->with('error', 'Akun tidak ditemukan.');
        }
        if ((int) $target['id'] === current_user()['id']) {
            return redirect()->to('/dapur/anggota')->with('error', 'Anda tidak bisa membekukan akun sendiri.');
        }

        $active = (int) $target['is_active'] === 1 ? 0 : 1;
        $users->update($id, ['is_active' => $active]);

        return redirect()->to('/dapur/anggota')
            ->with('success', $target['name'] . ($active ? ' diaktifkan kembali.' : ' dibekukan.'));
    }
}
