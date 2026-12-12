<?php

namespace App\Repositories;

use App\Contracts\SupplyRequestInterface;

class SupplyRequestRepository extends BaseRepository implements SupplyRequestInterface
{
    public function __construct()
    {
        parent::__construct('SupplyRequest');
    }
}
