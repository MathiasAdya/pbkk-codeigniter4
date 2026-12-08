<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityLogModel extends Model
{
    protected $table         = 'activity_logs';
    protected $returnType    = 'array';
    protected $allowedFields = ['user_id', 'activity', 'description', 'ip_address', 'created_at'];

    /** Mencatat aktivitas penting (NFR-015). */
    public static function record(?int $userId, string $activity, string $description): void
    {
        $ip = is_cli() ? 'cli' : service('request')->getIPAddress();
        (new self())->insert(['user_id' => $userId, 'activity' => $activity, 'description' => mb_substr($description, 0, 255),
            'ip_address' => $ip, 'created_at' => date('Y-m-d H:i:s')]);
    }
}
