<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Skema TIKETIN (PRD bab 8): 13 tabel utama + 3 tabel pendukung
 * (booking_attendees, password_resets, settings).
 */
class CreateTiketinSchema extends Migration
{
    private array $ts = [
        'created_at' => ['type' => 'DATETIME', 'null' => true],
        'updated_at' => ['type' => 'DATETIME', 'null' => true],
    ];

    private function id(): array
    {
        return ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true];
    }

    private function fk(bool $null = false): array
    {
        return ['type' => 'INT', 'unsigned' => true, 'null' => $null];
    }

    private function money(): array
    {
        return ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0];
    }

    public function up(): void
    {
        $f = $this->forge;

        // 1. roles
        $f->addField(['id' => $this->id(),
            'role_name'   => ['type' => 'VARCHAR', 'constraint' => 30],
            'label'       => ['type' => 'VARCHAR', 'constraint' => 50],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ])->addPrimaryKey('id')->addUniqueKey('role_name')->createTable('roles');

        // 2. users
        $f->addField(['id' => $this->id(),
            'role_id'       => $this->fk(),
            'name'          => ['type' => 'VARCHAR', 'constraint' => 100],
            'email'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'password'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'phone'         => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'status'        => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
            'last_login_at' => ['type' => 'DATETIME', 'null' => true],
        ] + $this->ts + ['deleted_at' => ['type' => 'DATETIME', 'null' => true]])
            ->addPrimaryKey('id')->addUniqueKey('email')->addKey('role_id')
            ->addForeignKey('role_id', 'roles', 'id', 'CASCADE', 'RESTRICT')
            ->createTable('users');

        // pendukung FR-004: token reset password (yang disimpan hanya hash-nya)
        $f->addField(['id' => $this->id(),
            'user_id'    => $this->fk(),
            'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'expires_at' => ['type' => 'DATETIME'],
            'used_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ])->addPrimaryKey('id')->addUniqueKey('token_hash')
            ->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE')
            ->createTable('password_resets');

        // 3. event_categories
        $f->addField(['id' => $this->id(),
            'category_name' => ['type' => 'VARCHAR', 'constraint' => 80],
            'slug'          => ['type' => 'VARCHAR', 'constraint' => 90],
            'icon'          => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'bi-ticket-perforated'],
            'description'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ] + $this->ts + ['deleted_at' => ['type' => 'DATETIME', 'null' => true]])
            ->addPrimaryKey('id')->addUniqueKey('category_name')->addUniqueKey('slug')
            ->createTable('event_categories');

        // 4. events
        $f->addField(['id' => $this->id(),
            'organizer_id' => $this->fk(),
            'category_id'  => $this->fk(),
            'event_name'   => ['type' => 'VARCHAR', 'constraint' => 150],
            'slug'         => ['type' => 'VARCHAR', 'constraint' => 170],
            'description'  => ['type' => 'TEXT'],
            'poster'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'event_date'   => ['type' => 'DATE'],
            'start_time'   => ['type' => 'TIME'],
            'end_time'     => ['type' => 'TIME'],
            'venue'        => ['type' => 'VARCHAR', 'constraint' => 150],
            'city'         => ['type' => 'VARCHAR', 'constraint' => 80],
            'address'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'status'       => ['type' => 'ENUM', 'constraint' => ['draft', 'published', 'archived'], 'default' => 'draft'],
        ] + $this->ts + ['deleted_at' => ['type' => 'DATETIME', 'null' => true]])
            ->addPrimaryKey('id')->addUniqueKey('slug')->addKey(['status', 'event_date'])
            ->addKey('organizer_id')->addKey('category_id')
            ->addForeignKey('organizer_id', 'users', 'id', 'CASCADE', 'RESTRICT')
            ->addForeignKey('category_id', 'event_categories', 'id', 'CASCADE', 'RESTRICT')
            ->createTable('events');

        // 5. ticket_categories (Available = quota - reserved_qty - sold_qty)
        $f->addField(['id' => $this->id(),
            'event_id'      => $this->fk(),
            'ticket_name'   => ['type' => 'VARCHAR', 'constraint' => 80],
            'description'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'price'         => $this->money(),
            'quota'         => ['type' => 'INT', 'unsigned' => true],
            'reserved_qty'  => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'sold_qty'      => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'max_per_order' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 5],
            'sale_start'    => ['type' => 'DATETIME'],
            'sale_end'      => ['type' => 'DATETIME'],
            'status'        => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
            'CONSTRAINT chk_ticket_stock CHECK (quota >= reserved_qty + sold_qty)',
        ] + $this->ts + ['deleted_at' => ['type' => 'DATETIME', 'null' => true]])
            ->addPrimaryKey('id')->addKey('event_id')
            ->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'RESTRICT')
            ->createTable('ticket_categories');

        // 6. bookings
        $f->addField(['id' => $this->id(),
            'booking_code'   => ['type' => 'VARCHAR', 'constraint' => 20],
            'user_id'        => $this->fk(),
            'event_id'       => $this->fk(),
            'booking_date'   => ['type' => 'DATETIME'],
            'customer_name'  => ['type' => 'VARCHAR', 'constraint' => 100],
            'customer_email' => ['type' => 'VARCHAR', 'constraint' => 150],
            'customer_phone' => ['type' => 'VARCHAR', 'constraint' => 20],
            'subtotal'       => $this->money(),
            'admin_fee'      => $this->money(),
            'discount'       => $this->money(),
            'total_amount'   => $this->money(),
            'status'         => ['type' => 'ENUM', 'constraint' => ['pending', 'paid', 'expired', 'cancelled', 'refunded'], 'default' => 'pending'],
            'expired_at'     => ['type' => 'DATETIME'],
            'paid_at'        => ['type' => 'DATETIME', 'null' => true],
        ] + $this->ts)
            ->addPrimaryKey('id')->addUniqueKey('booking_code')
            ->addKey('user_id')->addKey('event_id')->addKey(['status', 'expired_at'])
            ->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT')
            ->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'RESTRICT')
            ->createTable('bookings');

        // 7. booking_items (unit_price = snapshot harga saat transaksi)
        $f->addField(['id' => $this->id(),
            'booking_id'         => $this->fk(),
            'ticket_category_id' => $this->fk(),
            'ticket_name'        => ['type' => 'VARCHAR', 'constraint' => 80],
            'quantity'           => ['type' => 'SMALLINT', 'unsigned' => true],
            'unit_price'         => $this->money(),
            'subtotal'           => $this->money(),
        ])->addPrimaryKey('id')->addKey('booking_id')->addKey('ticket_category_id')
            ->addForeignKey('booking_id', 'bookings', 'id', 'CASCADE', 'CASCADE')
            ->addForeignKey('ticket_category_id', 'ticket_categories', 'id', 'CASCADE', 'RESTRICT')
            ->createTable('booking_items');

        // pendukung FR-030: data peserta per tiket, diisi sebelum bayar
        $f->addField(['id' => $this->id(),
            'booking_item_id' => $this->fk(),
            'attendee_name'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'attendee_email'  => ['type' => 'VARCHAR', 'constraint' => 150],
        ])->addPrimaryKey('id')->addKey('booking_item_id')
            ->addForeignKey('booking_item_id', 'booking_items', 'id', 'CASCADE', 'CASCADE')
            ->createTable('booking_attendees');

        // 8. payments (success_key unik → hanya satu pembayaran sukses per booking)
        $f->addField(['id' => $this->id(),
            'booking_id'        => $this->fk(),
            'payment_reference' => ['type' => 'VARCHAR', 'constraint' => 30],
            'payment_method'    => ['type' => 'ENUM', 'constraint' => ['va', 'qris', 'ewallet', 'transfer']],
            'pay_code'          => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'amount'            => $this->money(),
            'payment_status'    => ['type' => 'ENUM', 'constraint' => ['pending', 'paid', 'failed', 'expired', 'refunded'], 'default' => 'pending'],
            'proof_file'        => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'note'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'verified_by'       => $this->fk(true),
            'success_key'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'paid_at'           => ['type' => 'DATETIME', 'null' => true],
        ] + $this->ts)
            ->addPrimaryKey('id')->addUniqueKey('payment_reference')->addUniqueKey('success_key')
            ->addKey('booking_id')->addKey('payment_status')
            ->addForeignKey('booking_id', 'bookings', 'id', 'CASCADE', 'RESTRICT')
            ->addForeignKey('verified_by', 'users', 'id', 'CASCADE', 'SET NULL')
            ->createTable('payments');

        // 9. e_tickets
        $f->addField(['id' => $this->id(),
            'booking_item_id' => $this->fk(),
            'ticket_code'     => ['type' => 'VARCHAR', 'constraint' => 20],
            'attendee_name'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'attendee_email'  => ['type' => 'VARCHAR', 'constraint' => 150],
            'qr_token'        => ['type' => 'CHAR', 'constraint' => 64],
            'status'          => ['type' => 'ENUM', 'constraint' => ['valid', 'used', 'cancelled'], 'default' => 'valid'],
            'issued_at'       => ['type' => 'DATETIME'],
            'used_at'         => ['type' => 'DATETIME', 'null' => true],
            'emailed_at'      => ['type' => 'DATETIME', 'null' => true],
        ])->addPrimaryKey('id')->addUniqueKey('ticket_code')->addUniqueKey('qr_token')->addKey('booking_item_id')
            ->addForeignKey('booking_item_id', 'booking_items', 'id', 'CASCADE', 'RESTRICT')
            ->createTable('e_tickets');

        // 10. check_ins (semua percobaan dicatat; success_key unik → satu check-in sukses per tiket)
        $f->addField(['id' => $this->id(),
            'e_ticket_id'  => $this->fk(true),
            'event_id'     => $this->fk(),
            'officer_id'   => $this->fk(),
            'checkin_time' => ['type' => 'DATETIME'],
            'status'       => ['type' => 'ENUM', 'constraint' => ['success', 'rejected']],
            'note'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'success_key'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
        ])->addPrimaryKey('id')->addUniqueKey('success_key')->addKey('event_id')->addKey('e_ticket_id')
            ->addForeignKey('e_ticket_id', 'e_tickets', 'id', 'CASCADE', 'RESTRICT')
            ->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'RESTRICT')
            ->addForeignKey('officer_id', 'users', 'id', 'CASCADE', 'RESTRICT')
            ->createTable('check_ins');

        // 11. payment_logs (gateway_event_id unik → notifikasi ulang tidak diproses dua kali)
        $f->addField(['id' => $this->id(),
            'payment_id'       => $this->fk(true),
            'gateway_event_id' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'payload'          => ['type' => 'TEXT'],
            'signature_valid'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'result'           => ['type' => 'VARCHAR', 'constraint' => 120],
            'processed_at'     => ['type' => 'DATETIME'],
        ])->addPrimaryKey('id')->addUniqueKey('gateway_event_id')->addKey('payment_id')
            ->addForeignKey('payment_id', 'payments', 'id', 'CASCADE', 'SET NULL')
            ->createTable('payment_logs');

        // 12. activity_logs (audit, NFR-015)
        $f->addField(['id' => $this->id(),
            'user_id'     => $this->fk(true),
            'activity'    => ['type' => 'VARCHAR', 'constraint' => 60],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255],
            'ip_address'  => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'  => ['type' => 'DATETIME'],
        ])->addPrimaryKey('id')->addKey(['user_id', 'created_at'])
            ->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'SET NULL')
            ->createTable('activity_logs');

        // 13. event_officers
        $f->addField(['id' => $this->id(),
            'event_id'    => $this->fk(),
            'officer_id'  => $this->fk(),
            'assigned_at' => ['type' => 'DATETIME'],
        ])->addPrimaryKey('id')->addUniqueKey(['event_id', 'officer_id'])
            ->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'CASCADE')
            ->addForeignKey('officer_id', 'users', 'id', 'CASCADE', 'CASCADE')
            ->createTable('event_officers');

        // pendukung halaman Settings
        $f->addField([
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'setting_value' => ['type' => 'VARCHAR', 'constraint' => 255],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ])->addPrimaryKey('setting_key')->createTable('settings');
    }

    public function down(): void
    {
        foreach (['settings', 'event_officers', 'activity_logs', 'payment_logs', 'check_ins', 'e_tickets', 'payments',
                     'booking_attendees', 'booking_items', 'bookings', 'ticket_categories', 'events',
                     'event_categories', 'password_resets', 'users', 'roles'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
