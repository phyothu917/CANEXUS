<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\PlatformSettings;

class PlatformSettingController extends Controller
{
    public function __construct(PlatformSettings $platformSettings)
    {
        parent::__construct($platformSettings);
    }
}
