<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\roles;

class RoleController extends Controller
{
    public function __construct(roles $roleService)
    {
        parent::__construct($roleService);
    }
}
