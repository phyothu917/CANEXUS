<?php

namespace App\Repositories;

use App\Contracts\FactoryMembershipInterface;

class FactoryMembershipRepository extends BaseRepository implements FactoryMembershipInterface
{
    public function __construct()
    {
        parent::__construct('FactoryMembership');
    }
}
