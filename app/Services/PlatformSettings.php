<?php

namespace App\Services;

use App\Contracts\PlatformSettingInterface;

class PlatformSettings extends Common
{
    public function __construct(PlatformSettingInterface $platformSettingRepository)
    {
        parent::__construct($platformSettingRepository);
    }
}
