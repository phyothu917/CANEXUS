<?php

namespace App\Repositories;

use App\Contracts\FactoryInterface;

class FactoryRepository extends BaseRepository implements FactoryInterface
{
    public function __construct()
    {
        parent::__construct('Factory');
    }
}
