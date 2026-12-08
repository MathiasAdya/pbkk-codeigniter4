<?php

namespace App\Controllers\Admin;

use App\Models\ActivityLogModel;
use App\Models\RoleModel;
use App\Models\UserModel;

/** Kelola pengguna & peran (FR-005, FR-007). Khusus Super Admin. */
class UserController extends AdminController
{
    public function index(): string
    {
        $model = (new UserModel())->withRole();
        $q     = trim((string) $this->request->getGet('q'));
        $role  = (string) $this->request->getGet('role');
        if ($q !== '') {
            $model->groupStart()->like('users.name', $q)->orLike('users.email', $q)->groupEnd();
        }
        if ($role !== '') {
            $model->where('roles.role_name', $role);
        }

        return view('admin/users/index', ['title' => 'Data Pengguna', 'users' => $model->orderBy('users.id', 'DESC')->paginate(12),
            'pager' => $model->pager, 'q' => $q, 'role' => $role, 'roles' => (new RoleModel())->findAll()]);
    }

    public function new(): string
    {
        return view('admin/users/form', ['title' => 'Tambah Pengguna', 'account' => null, 'roles' => (new RoleModel())->findAll()]);
    }

    public function edit(int $id): string
    {
        $user = (new UserModel())->find($id) ?? throw $this->notFound();

        return view('admin/users/form', ['title' => 'Ubah Pengguna', 'account' => $user, 'roles' => (new RoleModel())->findAll()]);
    }

    public function create()
    {
        return $this->save(null);
    }

    public function update(int $id)
    {
        return $this->save((new UserModel())->find($id) ?? throw $this->notFound());
    }

    private function save(?array $account)
    {
        $id    = $account['id'] ?? 0;
        $rules = [
            'name'    => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[100]'],
            'email'   => ['label' => 'Email', 'rules' => "required|valid_email|is_unique[users.email,id,{$id}]"],
            'phone'   => ['label' => 'Nomor HP', 'rules' => 'permit_empty|regex_match[/^(\+62|62|0)8[0-9]{7,11}$/]'],
            'role_id' => ['label' => 'Peran', 'rules' => 'required|is_not_unique[roles.id]'],
            'status'  => ['label' => 'Status', 'rules' => 'required|in_list[active,inactive]'],
            'password' => ['label' => 'Kata sandi', 'rules' => ($account ? 'permit_empty|' : 'required|') . 'min_length[8]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]',
                'errors' => ['regex_match' => 'Kata sandi harus berisi huruf dan angka.']],
        ];
        $post          = $this->request->getPost();
        $post['email'] = strtolower(trim((string) ($post['email'] ?? '')));
        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        if ($account && (int) $account['id'] === $this->user()['id'] && ($post['status'] !== 'active' || (int) $post['role_id'] !== (int) $account['role_id'])) {
            return redirect()->back()->withInput()->with('error', 'Anda tidak dapat menonaktifkan atau mengubah peran akun sendiri.');
        }
        $data = ['name' => trim($post['name']), 'email' => $post['email'], 'phone' => $post['phone'] ?: null,
            'role_id' => (int) $post['role_id'], 'status' => $post['status'], 'password' => $post['password'] ?? ''];

        $model = new UserModel();
        $account ? $model->update($account['id'], $data) : $model->insert($data);
        ActivityLogModel::record($this->user()['id'], $account ? 'user.update' : 'user.create', ($account ? 'Mengubah' : 'Membuat') . ' akun ' . $data['email']);

        return redirect()->to(site_url('admin/users'))->with('success', 'Data pengguna disimpan.');
    }

    /** FR-007 aktifkan / nonaktifkan akun. */
    public function toggle(int $id)
    {
        $model = new UserModel();
        $user  = $model->find($id) ?? throw $this->notFound();
        if ($id === $this->user()['id']) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }
        $status = $user['status'] === 'active' ? 'inactive' : 'active';
        $model->update($id, ['status' => $status]);
        ActivityLogModel::record($this->user()['id'], 'user.' . $status, ($status === 'active' ? 'Mengaktifkan' : 'Menonaktifkan') . ' akun ' . $user['email']);

        return redirect()->back()->with('success', 'Akun ' . $user['name'] . ' kini ' . ($status === 'active' ? 'aktif' : 'nonaktif') . '.');
    }

    public function delete(int $id)
    {
        $model = new UserModel();
        $user  = $model->find($id) ?? throw $this->notFound();
        $db    = db_connect();
        if ($id === $this->user()['id']) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }
        $refs = $db->table('bookings')->where('user_id', $id)->countAllResults() + $db->table('events')->where('organizer_id', $id)->countAllResults();
        if ($refs > 0) {
            return redirect()->back()->with('error', 'Akun memiliki riwayat transaksi/acara. Nonaktifkan saja agar histori tetap utuh.');
        }
        $model->delete($id);
        ActivityLogModel::record($this->user()['id'], 'user.delete', 'Menghapus akun ' . $user['email']);

        return redirect()->back()->with('success', 'Pengguna dihapus.');
    }
}
