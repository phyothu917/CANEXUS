<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogs;

class ActivityLogController extends Controller
{
    public function __construct(ActivityLogs $activityLogs)
    {
        parent::__construct($activityLogs);
    }
}
