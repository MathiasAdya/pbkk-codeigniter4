<?php

namespace App\Database\Seeds;

use App\Models\SettingModel;
use App\Models\UserModel;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\TicketService;
use CodeIgniter\Database\Seeder;

/**
 * Data demo TIKETIN: peran, akun tiap peran, kategori PRD, acara + poster, kategori tiket,
 * petugas, pengaturan, lalu transaksi yang dibuat lewat service asli (bukan insert manual),
 * sehingga stok, e-tiket, dan check-in selalu konsisten dengan aturan bisnis.
 *
 *   php spark db:seed DemoSeeder      (jalankan setelah migrate:refresh)
 */
class DemoSeeder extends Seeder
{
    private const PASSWORD = 'Tiketin#2026';

    public function run()
    {
        helper('text');
        $db  = $this->db;
        $now = date('Y-m-d H:i:s');

        // --- Peran (FR-006 RBAC) -------------------------------------------------------------------
        $roles = [
            ['super_admin', 'Super Admin', 'Mengelola seluruh sistem, pengguna, dan konfigurasi'],
            ['organizer', 'Event Organizer', 'Mengelola acara, tiket, dan laporan miliknya'],
            ['officer', 'Ticket Officer', 'Memvalidasi e-tiket saat check-in'],
            ['customer', 'Pelanggan', 'Memesan dan membayar tiket'],
        ];
        foreach ($roles as [$name, $label, $desc]) {
            $db->table('roles')->insert(['role_name' => $name, 'label' => $label, 'description' => $desc]);
        }
        $roleId = array_column($db->table('roles')->get()->getResultArray(), 'id', 'role_name');

        // --- Pengguna --------------------------------------------------------------------------
        $users = new UserModel();
        $make  = function (string $role, string $name, string $email, string $phone) use ($users, $roleId): int {
            return (int) $users->insert(['role_id' => $roleId[$role], 'name' => $name, 'email' => $email,
                'password' => self::PASSWORD, 'phone' => $phone, 'status' => 'active']);
        };
        $admin    = $make('super_admin', 'Raka Pradipta', 'admin@tiketin.test', '081230001001');
        $org1     = $make('organizer', 'Sinar Kreasi Event', 'organizer@tiketin.test', '081230002002');
        $org2     = $make('organizer', 'Kampus Nusantara Fest', 'organizer2@tiketin.test', '081230002003');
        $officer  = $make('officer', 'Dimas Arya (Gate A)', 'officer@tiketin.test', '081230003004');
        $officer2 = $make('officer', 'Nadia Putri (Gate B)', 'officer2@tiketin.test', '081230003005');
        $customers = [
            $make('customer', 'Alya Rahmawati', 'customer@tiketin.test', '081230004006'),
            $make('customer', 'Bima Saputra', 'bima@tiketin.test', '081230004007'),
            $make('customer', 'Citra Lestari', 'citra@tiketin.test', '081230004008'),
            $make('customer', 'Fajar Nugroho', 'fajar@tiketin.test', '081230004009'),
        ];

        // --- Pengaturan aplikasi ---------------------------------------------------------------
        (new SettingModel())->put([
            'app_name' => 'TIKETIN', 'admin_fee' => '5000', 'payment_timeout_minutes' => '15',
            'support_email' => 'bantuan@tiketin.test', 'bank_account' => 'BCA 7650012345 a.n. PT Tiketin Nusantara',
        ]);

        // --- Kategori acara (PRD 5.3) ----------------------------------------------------------
        $cats = [
            ['Seminar', 'seminar', 'bi-mic', 'Talkshow, seminar, dan konferensi'],
            ['Konser', 'konser', 'bi-music-note-beamed', 'Konser musik dan pertunjukan'],
            ['Pendidikan', 'pendidikan', 'bi-mortarboard', 'Workshop, bootcamp, dan kelas'],
            ['Festival', 'festival', 'bi-balloon', 'Festival kuliner, seni, dan budaya'],
            ['Komunitas', 'komunitas', 'bi-people', 'Meetup dan acara komunitas'],
        ];
        foreach ($cats as [$name, $slug, $icon, $desc]) {
            $db->table('event_categories')->insert(['category_name' => $name, 'slug' => $slug, 'icon' => $icon, 'description' => $desc, 'created_at' => $now, 'updated_at' => $now]);
        }
        $catId = array_column($db->table('event_categories')->get()->getResultArray(), 'id', 'slug');

        // --- Acara + poster --------------------------------------------------------------------
        $d = static fn (int $days) => date('Y-m-d', strtotime("+{$days} days"));
        $events = [
            // [nama, kategori, organizer, +hari, mulai, selesai, venue, kota, alamat, status, warna1, warna2, tiket[]]
            ['Senandung Senja Live Concert', 'konser', $org1, 19, '19:00', '22:30', 'Jatim Expo Convention Hall', 'Surabaya', 'Jl. Ahmad Yani No. 99',
                'published', '#123B72', '#F59E0B', [['Early Bird', 175000, 40, 'Harga khusus pembeli awal'], ['Regular', 250000, 300, null], ['VIP', 550000, 60, 'Area depan panggung + merchandise']]],
            ['Seminar Nasional AI untuk UMKM', 'seminar', $org2, 11, '08:30', '15:00', 'Auditorium Pascasarjana ITS', 'Surabaya', 'Kampus ITS Sukolilo',
                'published', '#0F766E', '#5EEAD4', [['Mahasiswa', 50000, 150, 'Wajib menunjukkan KTM'], ['Umum', 85000, 120, null]]],
            ['Bootcamp Laravel & CodeIgniter 2 Hari', 'pendidikan', $org2, 26, '09:00', '16:00', 'Coworking Koridor', 'Surabaya', 'Jl. Tunjungan No. 1-3',
                'published', '#4C1D95', '#C084FC', [['Reguler', 350000, 30, 'Termasuk sertifikat'], ['Bawa Teman (2 orang)', 600000, 10, null]]],
            ['Festival Kuliner Nusantara 2027', 'festival', $org1, 33, '10:00', '22:00', 'Lapangan Kodam Brawijaya', 'Surabaya', 'Jl. Raya Darmo',
                'published', '#9A3412', '#FDBA74', [['Tiket Harian', 35000, 800, null], ['Terusan 3 Hari', 90000, 200, 'Berlaku 3 hari festival']]],
            ['Meetup Komunitas Open Source Jatim', 'komunitas', $org2, 6, '13:00', '17:00', 'Dilo Surabaya', 'Surabaya', 'Jl. Ketintang Baru No. 2',
                'published', '#1E3A8A', '#60A5FA', [['Peserta', 0, 80, 'Gratis, wajib registrasi']]],
            ['Jazz di Taman Kota', 'konser', $org1, 47, '18:30', '22:00', 'Taman Bungkul', 'Surabaya', 'Jl. Taman Bungkul, Darmo',
                'published', '#065F46', '#FCD34D', [['Presale', 120000, 100, null], ['Regular', 160000, 250, null]]],
            ['Workshop UI/UX Design Sprint', 'pendidikan', $org1, 15, '09:00', '15:00', 'Ruang Kreatif Siola', 'Surabaya', 'Jl. Tunjungan No. 1',
                'published', '#BE185D', '#F9A8D4', [['Peserta', 150000, 6, 'Kelas kecil, kuota terbatas']]],
            ['Talkshow Karier Digital 2027', 'seminar', $org1, 40, '10:00', '12:00', 'Online + Studio TIKETIN', 'Surabaya', 'Jl. Raya Kertajaya',
                'draft', '#334155', '#94A3B8', [['Umum', 25000, 200, null]]],
        ];

        if (! is_dir(FCPATH . 'uploads/posters')) {
            mkdir(FCPATH . 'uploads/posters', 0775, true);
        }
        $eventIds = $ticketIds = [];
        foreach ($events as $i => [$name, $cat, $org, $days, $st, $en, $venue, $city, $addr, $status, $c1, $c2, $tickets]) {
            $poster = bin2hex(random_bytes(10)) . '.svg';
            file_put_contents(FCPATH . 'uploads/posters/' . $poster, $this->poster($name, $cat, $d($days), $venue, $c1, $c2, $i));
            $db->table('events')->insert([
                'organizer_id' => $org, 'category_id' => $catId[$cat], 'event_name' => $name, 'slug' => url_title($name, '-', true),
                'description' => $this->description($name, $cat), 'poster' => $poster, 'event_date' => $d($days),
                'start_time' => $st, 'end_time' => $en, 'venue' => $venue, 'city' => $city, 'address' => $addr,
                'status' => $status, 'created_at' => date('Y-m-d H:i:s', strtotime('-' . (20 - $i) . ' days')), 'updated_at' => $now,
            ]);
            $eventId    = (int) $db->insertID();
            $eventIds[] = $eventId;
            foreach ($tickets as $k => [$tname, $price, $quota, $desc]) {
                $db->table('ticket_categories')->insert([
                    'event_id' => $eventId, 'ticket_name' => $tname, 'description' => $desc, 'price' => $price, 'quota' => $quota,
                    'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => $quota < 10 ? 2 : 5,
                    // Kategori ke-2 konser pertama dibuat "segera dibuka" untuk menunjukkan status upcoming.
                    'sale_start' => $i === 5 && $k === 1 ? date('Y-m-d 10:00:00', strtotime('+5 days')) : date('Y-m-d 00:00:00', strtotime('-14 days')),
                    'sale_end' => date('Y-m-d 23:59:00', strtotime('+' . ($days - 1) . ' days')),
                    'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
                ]);
                $ticketIds[$i][$k] = (int) $db->insertID();
            }
        }

        // --- Penugasan petugas (FR-052/053) --------------------------------------------------------
        foreach ($eventIds as $i => $eid) {
            $db->table('event_officers')->insert(['event_id' => $eid, 'officer_id' => $officer, 'assigned_at' => $now]);
            if ($i % 2 === 0) {
                $db->table('event_officers')->insert(['event_id' => $eid, 'officer_id' => $officer2, 'assigned_at' => $now]);
            }
        }

        // --- Transaksi demo lewat service ------------------------------------------------------
        $booking = new BookingService($db);
        $payment = new PaymentService($db);
        $ticket  = new TicketService($db);
        $people  = $db->table('users')->whereIn('id', $customers)->get()->getResultArray();
        $people  = array_column($people, null, 'id');
        $extra   = ['Rina Kusuma', 'Yoga Pratama', 'Sekar Ayu', 'Teguh Santoso', 'Lala Anindya', 'Arif Hidayat', 'Maya Sari', 'Hendra Wijaya'];

        $order = function (int $uid, int $ev, array $qty, string $method = 'va', ?int $daysAgo = null, bool $pay = true) use ($booking, $payment, $eventIds, $ticketIds, $people, $extra, $db) {
            $u = $people[$uid];
            $quantities = $attendees = [];
            $n = 0;
            foreach ($qty as $k => $q) {
                $tid = $ticketIds[$ev][$k];
                $quantities[$tid] = $q;
                for ($i = 0; $i < $q; $i++, $n++) {
                    $name = $n === 0 ? $u['name'] : $extra[($uid + $n * 3) % count($extra)];
                    $attendees[$tid][$i] = ['name' => $name, 'email' => strtolower(str_replace(' ', '.', $name)) . '@mail.test'];
                }
            }
            $b = $booking->create($uid, $eventIds[$ev], $quantities,
                ['name' => $u['name'], 'email' => $u['email'], 'phone' => $u['phone']], $attendees);
            $p = $payment->create($db->table('bookings')->where('id', $b['id'])->get()->getRowArray(), $method);
            if ($pay) {
                $payment->handleNotification($payment->sandboxNotification($p, 'settlement'));
            }
            if ($daysAgo !== null) {
                $t = date('Y-m-d H:i:s', strtotime("-{$daysAgo} days " . random_int(8, 20) . ':' . random_int(10, 59)));
                $paid = date('Y-m-d H:i:s', strtotime($t . ' +4 minutes'));
                $db->table('bookings')->where('id', $b['id'])->update(['booking_date' => $t, 'created_at' => $t, 'expired_at' => date('Y-m-d H:i:s', strtotime($t . ' +15 minutes'))] + ($pay ? ['paid_at' => $paid] : []));
                $db->table('payments')->where('booking_id', $b['id'])->update(['created_at' => $t] + ($pay ? ['paid_at' => $paid] : []));
                $db->table('e_tickets')->whereIn('booking_item_id', static fn ($q) => $q->select('id')->from('booking_items')->where('booking_id', $b['id']))->update(['issued_at' => $paid]);
            }

            return $b;
        };

        [$alya, $bima, $citra, $fajar] = $customers;
        // Penjualan tersebar 7 hari terakhir (grafik dashboard).
        $order($alya, 0, [0 => 2], 'va', 6);
        $order($bima, 0, [1 => 3], 'qris', 6);
        $order($citra, 1, [0 => 2], 'ewallet', 5);
        $order($fajar, 3, [0 => 4], 'va', 5);
        $order($bima, 2, [0 => 1], 'va', 4);
        $order($citra, 0, [2 => 2], 'qris', 3);
        $order($fajar, 1, [1 => 2], 'va', 3);
        $order($alya, 4, [0 => 2], 'va', 2);
        $order($bima, 3, [1 => 2], 'ewallet', 2);
        $order($citra, 5, [0 => 3], 'qris', 1);
        $order($fajar, 0, [1 => 2], 'va', 1);
        $order($alya, 1, [0 => 1], 'qris', 0);
        $order($bima, 4, [0 => 3], 'va', 0);
        // Workshop UI/UX (kuota 6) dibuat habis terjual.
        $order($citra, 6, [0 => 2], 'va', 4);
        $order($fajar, 6, [0 => 2], 'qris', 2);
        $order($bima, 6, [0 => 2], 'va', 1);

        // Booking yang sudah kedaluwarsa (stok dilepas otomatis oleh housekeeping).
        $exp = $order($fajar, 2, [0 => 1], 'va', 1, false);
        $db->table('bookings')->where('id', $exp['id'])->update(['expired_at' => date('Y-m-d H:i:s', strtotime('-1 day'))]);
        $booking->expireDue();

        // Transfer manual dengan bukti, menunggu verifikasi admin (FR-037/041).
        $tr = $order($bima, 5, [0 => 1], 'transfer', null, false);
        $proof = bin2hex(random_bytes(10)) . '.png';
        if (! is_dir(WRITEPATH . 'uploads/proofs')) {
            mkdir(WRITEPATH . 'uploads/proofs', 0775, true);
        }
        file_put_contents(WRITEPATH . 'uploads/proofs/' . $proof, $this->proofImage($tr));
        $db->table('payments')->where(['booking_id' => $tr['id'], 'payment_status' => 'pending'])
            ->update(['proof_file' => $proof, 'note' => 'Bukti transfer diunggah, menunggu verifikasi']);

        // Booking pelanggan utama yang masih menunggu pembayaran (untuk demo countdown).
        $order($alya, 3, [1 => 1], 'va', null, false);

        // Check-in sebagian peserta Meetup (acara terdekat) + satu percobaan pindai ulang yang ditolak.
        $meetupTickets = $db->table('e_tickets et')->select('et.ticket_code')
            ->join('booking_items bi', 'bi.id = et.booking_item_id')->join('bookings b', 'b.id = bi.booking_id')
            ->where('b.event_id', $eventIds[4])->orderBy('et.id')->get()->getResultArray();
        foreach (array_slice($meetupTickets, 0, 3) as $t) {
            $ticket->checkIn($t['ticket_code'], $eventIds[4], $officer);
        }
        if ($meetupTickets) {
            $ticket->checkIn($meetupTickets[0]['ticket_code'], $eventIds[4], $officer2);
        }

        // Aktivitas awal.
        $db->table('activity_logs')->insert(['user_id' => $admin, 'activity' => 'seed', 'description' => 'Data demo TIKETIN dibuat', 'ip_address' => '127.0.0.1', 'created_at' => $now]);
    }

    private function description(string $name, string $cat): string
    {
        $intro = [
            'konser'     => 'Malam penuh musik dengan tata suara dan cahaya kelas festival.',
            'seminar'    => 'Sesi berbagi wawasan bersama praktisi dan akademisi, dilanjutkan tanya jawab.',
            'pendidikan' => 'Kelas praktik langsung dengan mentor berpengalaman; bawa laptop sendiri.',
            'festival'   => 'Ratusan tenant, panggung hiburan, dan area keluarga dalam satu lokasi.',
            'komunitas'  => 'Ajang kumpul, berbagi, dan berjejaring antaranggota komunitas.',
        ][$cat];

        return "{$name}\n\n{$intro}\n\nKetentuan:\n• E-tiket berlaku untuk satu orang dan satu kali masuk.\n• Tunjukkan QR Code pada petugas di pintu masuk.\n• Tiket yang sudah dibayar tidak dapat dipindahtangankan tanpa persetujuan penyelenggara.";
    }

    /** Poster SVG sederhana bergaya "tiket" dengan gradasi berbeda per acara. */
    private function poster(string $name, string $cat, string $date, string $venue, string $c1, string $c2, int $seed): string
    {
        $words = explode(' ', $name);
        $lines = [];
        $line  = '';
        foreach ($words as $w) {
            if (strlen($line . ' ' . $w) > 18 && $line !== '') {
                $lines[] = $line;
                $line    = $w;
            } else {
                $line = trim($line . ' ' . $w);
            }
        }
        $lines[] = $line;
        $title = '';
        foreach ($lines as $i => $l) {
            // Judul di kiri bawah: pojok kiri atas dibiarkan kosong untuk badge tanggal pada kartu acara.
            $title .= '<text x="70" y="' . (560 - (count($lines) - 1 - $i) * 74) . '" font-size="64" font-weight="800" fill="#fff">' . htmlspecialchars($l) . '</text>';
        }
        $circles = '';
        mt_srand($seed * 97 + 13);
        for ($i = 0; $i < 7; $i++) {
            $circles .= sprintf('<circle cx="%d" cy="%d" r="%d" fill="%s" opacity="%.2f"/>', mt_rand(700, 1250), mt_rand(-50, 720), mt_rand(40, 210), $i % 2 ? $c2 : '#ffffff', mt_rand(8, 30) / 100);
        }
        $tgl = date('d.m.Y', strtotime($date));

        return <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1280 720" width="1280" height="720" font-family="Poppins, Segoe UI, Arial, sans-serif">
              <defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{$c1}"/><stop offset="1" stop-color="{$c2}"/></linearGradient></defs>
              <rect width="1280" height="720" fill="url(#g)"/>{$circles}
              <rect x="40" y="40" width="1200" height="640" rx="28" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="3" stroke-dasharray="14 12"/>
              <rect x="1000" y="90" width="210" height="46" rx="23" fill="#fff" fill-opacity=".2"/>
              <text x="1105" y="122" font-size="24" font-weight="700" fill="#fff" text-anchor="middle" letter-spacing="3">{$this->upper($cat)}</text>
              {$title}
              <text x="70" y="625" font-size="30" font-weight="600" fill="#fff">{$tgl}  ·  {$this->esc($venue)}</text>
              <text x="1210" y="650" font-size="22" fill="#fff" fill-opacity=".8" text-anchor="end" letter-spacing="4">TIKETIN</text>
            </svg>
            SVG;
    }

    private function upper(string $s): string
    {
        return strtoupper($s);
    }

    private function esc(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1);
    }

    /** Gambar bukti transfer tiruan (PNG via GD) untuk demo verifikasi manual. */
    private function proofImage(array $booking): string
    {
        $im = imagecreatetruecolor(480, 640);
        imagefill($im, 0, 0, imagecolorallocate($im, 248, 250, 252));
        $navy = imagecolorallocate($im, 18, 59, 114);
        $grey = imagecolorallocate($im, 100, 116, 139);
        imagefilledrectangle($im, 0, 0, 480, 90, $navy);
        imagestring($im, 5, 24, 36, 'M-BANKING  -  TRANSFER BERHASIL', imagecolorallocate($im, 255, 255, 255));
        $rows = ['Tujuan' => 'BCA 7650012345', 'Nama' => 'PT Tiketin Nusantara', 'Nominal' => 'Rp' . number_format((float) $booking['total_amount'], 0, ',', '.'),
            'Berita' => $booking['booking_code'], 'Waktu' => date('d/m/Y H:i')];
        $y = 140;
        foreach ($rows as $k => $v) {
            imagestring($im, 3, 24, $y, $k, $grey);
            imagestring($im, 5, 160, $y, $v, $navy);
            $y += 56;
        }
        ob_start();
        imagepng($im);

        return (string) ob_get_clean();
    }
}
