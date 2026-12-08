<?php

namespace App\Models;

use CodeIgniter\Model;

class RoleModel extends Model
{
    protected $table         = 'roles';
    protected $returnType    = 'array';
    protected $allowedFields = ['role_name', 'label', 'description'];

    public function idOf(string $roleName): int
    {
        return (int) ($this->where('role_name', $roleName)->first()['id'] ?? 0);
    }
}
