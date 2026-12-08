<?php

/**
 * Helper kecil seputar sesi pengguna ShopEase.
 */

if (! function_exists('current_user')) {
    /** Data user di session (id, name, email, role) atau null. */
    function current_user(): ?array
    {
        return session('user');
    }
}

if (! function_exists('home_for')) {
    /** Halaman awal tiap peran setelah masuk. */
    function home_for(?string $role): string
    {
        return in_array($role, ['admin', 'operator'], true) ? '/dapur' : '/kartu';
    }
}

if (! function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return [
            'customer' => 'Pelanggan',
            'admin'    => 'Admin',
            'operator' => 'Operator',
        ][$role] ?? 'Tamu';
    }
}

if (! function_exists('member_no')) {
    /** Nomor kartu anggota, mis. SE-26-000007. */
    function member_no(array $user): string
    {
        $year = isset($user['created_at']) ? date('y', strtotime($user['created_at'])) : date('y');

        return sprintf('SE-%s-%06d', $year, $user['id']);
    }
}
