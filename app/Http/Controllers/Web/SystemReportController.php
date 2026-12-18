<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\SystemReports;

class SystemReportController extends Controller
{
    public function __construct(SystemReports $systemReports)
    {
        parent::__construct($systemReports);
    }
}
