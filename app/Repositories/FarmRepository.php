<?php

namespace App\Repositories;

use App\Contracts\FarmInterface;

class FarmRepository extends BaseRepository implements FarmInterface
{
    public function __construct()
    {
        parent::__construct('Farm');
    }
}
