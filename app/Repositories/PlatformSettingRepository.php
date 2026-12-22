<?php

namespace App\Repositories;

use App\Contracts\PlatformSettingInterface;

class PlatformSettingRepository extends BaseRepository implements PlatformSettingInterface
{
    public function __construct()
    {
        parent::__construct('PlatformSetting');
    }
}
