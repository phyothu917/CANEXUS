<?php

namespace App\Repositories;

use App\Models\Role;
use App\Contracts\roleInterface;

class roleRepository extends baseRepository implements roleInterface
{
    public function __construct()
    {
        parent::__construct('Role');
    }
}
