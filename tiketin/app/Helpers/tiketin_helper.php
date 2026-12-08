<?php

if (! function_exists('session_payload')) {
    function session_payload(array $user): array
    {
        return ['id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email'],
            'role' => $user['role_name'], 'role_label' => $user['role_label']];
    }
}

if (! function_exists('current_user')) {
    function current_user(): ?array
    {
        return session('user');
    }
}

if (! function_exists('has_role')) {
    function has_role(string ...$roles): bool
    {
        $u = session('user');

        return $u !== null && in_array($u['role'], $roles, true);
    }
}

if (! function_exists('home_for')) {
    function home_for(string $role): string
    {
        return site_url(match ($role) {
            'customer' => 'customer/dashboard',
            'officer'  => 'admin/checkin',
            default    => 'admin/dashboard',
        });
    }
}

if (! function_exists('rupiah')) {
    function rupiah(float|int|string|null $n): string
    {
        return 'Rp' . number_format((float) $n, 0, ',', '.');
    }
}

if (! function_exists('tgl')) {
    /** Tanggal format Indonesia, mis. "Sab, 20 Des 2026". */
    function tgl(?string $date, bool $withDay = true, bool $withTime = false): string
    {
        if (! $date) {
            return '-';
        }
        $ts    = strtotime($date);
        $hari  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $s     = ($withDay ? $hari[(int) date('w', $ts)] . ', ' : '') . date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);

        return $withTime ? $s . ' ' . date('H:i', $ts) : $s;
    }
}

if (! function_exists('jam')) {
    function jam(?string $time): string
    {
        return $time ? substr($time, 0, 5) : '';
    }
}

if (! function_exists('status_badge')) {
    /** Lencana status dengan teks (tidak hanya warna). */
    function status_badge(string $status): string
    {
        [$cls, $label] = match ($status) {
            'pending'   => ['warning', 'Menunggu Bayar'],
            'paid'      => ['success', 'Lunas'],
            'expired'   => ['secondary', 'Kedaluwarsa'],
            'cancelled' => ['secondary', 'Dibatalkan'],
            'refunded'  => ['info', 'Refund'],
            'failed'    => ['danger', 'Gagal'],
            'valid'     => ['success', 'Valid'],
            'used'      => ['primary', 'Sudah Check-in'],
            'published' => ['success', 'Terbit'],
            'draft'     => ['secondary', 'Draf'],
            'archived'  => ['dark', 'Diarsipkan'],
            'active'    => ['success', 'Aktif'],
            'inactive'  => ['secondary', 'Nonaktif'],
            'on_sale'   => ['success', 'Dijual'],
            'upcoming'  => ['info', 'Segera Dibuka'],
            'closed'    => ['secondary', 'Penjualan Ditutup'],
            'soldout'   => ['danger', 'Habis'],
            'success'   => ['success', 'Berhasil'],
            'rejected'  => ['danger', 'Ditolak'],
            'deleted'   => ['danger', 'Terhapus'],
            default     => ['light', ucfirst($status)],
        };

        return '<span class="badge rounded-pill text-bg-' . $cls . ' tk-badge">' . esc($label) . '</span>';
    }
}

if (! function_exists('poster_url')) {
    function poster_url(?string $poster): string
    {
        return $poster ? base_url('uploads/posters/' . $poster) : base_url('assets/img/poster-default.svg');
    }
}

if (! function_exists('method_label')) {
    function method_label(string $m): string
    {
        return config('Tiketin')->paymentMethods[$m]['label'] ?? strtoupper($m);
    }
}

if (! function_exists('field_error')) {
    /** Pesan galat per-field dari validasi (flash 'errors'). Mendukung nama bertitik. */
    function field_error(string $name): string
    {
        $errors = session('errors') ?? [];
        $msg    = $errors[$name] ?? null;

        return $msg ? '<div class="invalid-feedback d-block">' . esc($msg) . '</div>' : '';
    }
}

if (! function_exists('invalid')) {
    function invalid(string $name): string
    {
        return isset((session('errors') ?? [])[$name]) ? ' is-invalid' : '';
    }
}

if (! function_exists('nav_active')) {
    function nav_active(string $prefix): string
    {
        return str_starts_with(uri_string(), trim($prefix, '/')) ? ' active' : '';
    }
}
