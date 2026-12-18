<?php

namespace App\Repositories;

use App\Contracts\SystemReportInterface;

class SystemReportRepository extends BaseRepository implements SystemReportInterface
{
    public function __construct()
    {
        parent::__construct('SystemReport');
    }
}
