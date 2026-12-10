<?php

namespace App\Repositories;

use App\Contracts\FactoryJoinRequestInterface;

class FactoryJoinRequestRepository extends BaseRepository implements FactoryJoinRequestInterface
{
    public function __construct()
    {
        parent::__construct('FactoryJoinRequest');
    }
}
