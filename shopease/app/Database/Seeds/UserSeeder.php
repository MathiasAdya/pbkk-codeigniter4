<?php

namespace App\Database\Seeds;

use App\Models\UserModel;
use CodeIgniter\Database\Seeder;

/**
 * Akun awal untuk uji coba tiap peran.
 * Kata sandi di-hash otomatis oleh callback UserModel::hashPassword.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Rania Admin',     'email' => 'admin@shopease.id',     'password' => 'Admin#2026',     'role' => 'admin',    'phone' => '081200000001', 'is_active' => 1],
            ['name' => 'Bima Operator',   'email' => 'operator@shopease.id',  'password' => 'Operator#2026',  'role' => 'operator', 'phone' => '081200000002', 'is_active' => 1],
            ['name' => 'Sekar Pelanggan', 'email' => 'pelanggan@shopease.id', 'password' => 'Pelanggan#2026', 'role' => 'customer', 'phone' => '081200000003', 'is_active' => 1],
            ['name' => 'Akun Dibekukan',  'email' => 'beku@shopease.id',      'password' => 'Beku#20260',     'role' => 'customer', 'phone' => null,           'is_active' => 0],
        ];

        $model = new UserModel();
        foreach ($users as $user) {
            if ($model->where('email', $user['email'])->first() === null) {
                $model->insert($user);
            }
        }
    }
}
