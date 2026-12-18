<?php

namespace App\Repositories;

use App\Models\Role;
use App\Contracts\RoleInterface;

class RoleRepository extends BaseRepository implements RoleInterface
{
    public function __construct()
    {
        parent::__construct('Role');
    }
}
