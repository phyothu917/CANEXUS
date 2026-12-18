<?php

namespace App\Contracts;

use App\Contracts\BaseInterface;
use Illuminate\Support\Collection;

interface PermissionInterface extends BaseInterface
{
    function getPermissionbyId($roleId);
}
