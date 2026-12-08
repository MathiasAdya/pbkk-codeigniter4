<?php

namespace App\Models;

use CodeIgniter\Model;
use Config\Tiketin;

class SettingModel extends Model
{
    protected $table         = 'settings';
    protected $primaryKey    = 'setting_key';
    protected $returnType    = 'array';
    protected $allowedFields = ['setting_key', 'setting_value', 'updated_at'];
    protected $useAutoIncrement = false;

    private static ?array $cache = null;

    public function all(): array
    {
        if (self::$cache === null) {
            $rows        = array_column($this->findAll(), 'setting_value', 'setting_key');
            self::$cache = $rows + config(Tiketin::class)->defaults;
        }

        return self::$cache;
    }

    public function get(string $key): string
    {
        return (string) ($this->all()[$key] ?? '');
    }

    public function put(array $values): void
    {
        foreach ($values as $key => $value) {
            $this->db->table('settings')->replace(['setting_key' => $key, 'setting_value' => (string) $value,
                'updated_at' => date('Y-m-d H:i:s')]);
        }
        self::$cache = null;
    }
}
