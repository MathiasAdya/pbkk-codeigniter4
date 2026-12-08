<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table          = 'users';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['role_id', 'name', 'email', 'password', 'phone', 'status', 'last_login_at'];
    protected $beforeInsert   = ['hashPassword', 'normalizeEmail'];
    protected $beforeUpdate   = ['hashPassword', 'normalizeEmail'];

    /** Kolom `password` selalu disimpan sebagai hash bcrypt (NFR-002). */
    protected function hashPassword(array $data): array
    {
        if (! empty($data['data']['password']) && ! str_starts_with($data['data']['password'], '$2y$')) {
            $data['data']['password'] = password_hash($data['data']['password'], PASSWORD_DEFAULT);
        } elseif (array_key_exists('password', $data['data']) && empty($data['data']['password'])) {
            unset($data['data']['password']);
        }

        return $data;
    }

    protected function normalizeEmail(array $data): array
    {
        if (isset($data['data']['email'])) {
            $data['data']['email'] = strtolower(trim($data['data']['email']));
        }

        return $data;
    }

    public function withRole(): self
    {
        return $this->select('users.*, roles.role_name, roles.label AS role_label')
            ->join('roles', 'roles.id = users.role_id');
    }

    public function findWithRole(int $id): ?array
    {
        return $this->withRole()->where('users.id', $id)->first();
    }

    /**
     * Mencocokkan kredensial. Bila email tidak ada, tetap menjalankan password_verify
     * terhadap hash tiruan agar waktu respons tidak membocorkan email terdaftar.
     */
    public function attempt(string $email, string $password): ?array
    {
        $user = $this->withRole()->where('users.email', strtolower(trim($email)))->first();
        $hash = $user['password'] ?? '$2y$10$abcdefghijklmnopqrstuuJ3QxX7k0o3sQf3lD8w3M6q7nq0Zq9yW';

        if (! password_verify($password, $hash) || $user === null) {
            return null;
        }

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $this->update($user['id'], ['password' => $password]);
        }

        return $user;
    }

    /** Daftar petugas (officer) aktif, untuk penugasan ke acara. */
    public function officers(): array
    {
        return $this->withRole()->where('roles.role_name', 'officer')->where('users.status', 'active')
            ->orderBy('users.name')->findAll();
    }

    public function organizers(): array
    {
        return $this->withRole()->whereIn('roles.role_name', ['organizer', 'super_admin'])
            ->where('users.status', 'active')->orderBy('users.name')->findAll();
    }
}
