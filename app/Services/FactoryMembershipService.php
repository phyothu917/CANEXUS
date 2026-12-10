<?php

namespace App\Services;

use App\Repositories\FactoryMembershipRepository;

class FactoryMembershipService extends Common
{
    public function __construct(FactoryMembershipRepository $factoryMembershipRepository)
    {
        parent::__construct($factoryMembershipRepository);
    }
}
