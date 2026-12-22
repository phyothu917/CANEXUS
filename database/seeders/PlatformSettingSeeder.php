<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;

class PlatformSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'app.name',
                'value' => (string) config('app.name'),
                'type' => 'string',
                'setting_group' => 'general',
                'description' => 'Application display name.',
                'is_public' => true,
            ],
            [
                'key' => 'app.timezone',
                'value' => (string) config('app.timezone'),
                'type' => 'string',
                'setting_group' => 'localization',
                'description' => 'Application default timezone.',
                'is_public' => false,
            ],
            [
                'key' => 'app.locale',
                'value' => (string) config('app.locale'),
                'type' => 'string',
                'setting_group' => 'localization',
                'description' => 'Application default locale.',
                'is_public' => false,
            ],
            [
                'key' => 'app.fallback_locale',
                'value' => (string) config('app.fallback_locale'),
                'type' => 'string',
                'setting_group' => 'localization',
                'description' => 'Application fallback locale.',
                'is_public' => false,
            ],
        ];

        foreach ($settings as $setting) {
            PlatformSetting::query()->firstOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
