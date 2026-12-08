<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * UserModel — satu-satunya pintu ke tabel users.
 * Field virtual `password` diubah menjadi `password_hash` lewat callback,
 * sehingga controller tidak pernah menyentuh hashing secara langsung.
 */
class UserModel extends Model
{
    protected $table         = 'users';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    // 'password' = field virtual: protectFields berjalan sebelum callback, lalu hashPassword menggantinya jadi password_hash.
    protected $allowedFields = ['name', 'email', 'password', 'password_hash', 'role', 'phone', 'is_active', 'last_login_at'];

    protected $beforeInsert = ['hashPassword'];
    protected $beforeUpdate = ['hashPassword'];

    public const ROLES = ['customer', 'admin', 'operator'];

    /** Hash bcrypt pengganti saat email tidak ditemukan (penyamaan waktu respons). */
    private const DUMMY_HASH = '$2y$10$HYbn5zyaRzO7dTJMHCVBguMGdnnSrVTIpifo3sDLUijEYwlpkIkEm';

    protected function hashPassword(array $data): array
    {
        if (isset($data['data']['password'])) {
            $data['data']['password_hash'] = password_hash($data['data']['password'], PASSWORD_DEFAULT);
            unset($data['data']['password']);
        }

        return $data;
    }

    public function findByEmail(string $email): ?array
    {
        return $this->where('email', strtolower(trim($email)))->first();
    }

    /**
     * Cek kredensial. Mengembalikan user bila email + sandi cocok, null bila tidak.
     * Untuk email yang tidak ada tetap menjalankan password_verify terhadap hash dummy
     * agar waktu respons tidak membocorkan apakah email terdaftar.
     */
    public function attempt(string $email, string $password): ?array
    {
        $user = $this->findByEmail($email);
        $hash = $user['password_hash'] ?? self::DUMMY_HASH;

        if (! password_verify($password, $hash) || $user === null) {
            return null;
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->update($user['id'], ['password' => $password]);
        }

        return $user;
    }

    /** Data minimum yang disimpan di session — tanpa hash. */
    public static function sessionPayload(array $user): array
    {
        return [
            'id'    => (int) $user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];
    }
}
