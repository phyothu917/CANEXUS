<?php

namespace App\Observers;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Auth;

class PlatformSettingObserver
{
    public function saving(PlatformSetting $setting): void
    {
        $setting->updated_by = Auth::id();
    }
}
