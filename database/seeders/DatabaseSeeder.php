<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PlatformSettingSeeder::class);

        if (app()->environment(['local', 'testing'])) {
            $this->call([
                LocalRbacSeeder::class,
                CanexusRolePermissionSeeder::class,
                MessageSeeder::class,
                MasterDataCategorySeeder::class,
                MasterDataItemSeeder::class,
                StockTransactionTypeSeeder::class,
                TripStatusSeeder::class,
                MyanmarAdministrativeDivisionSeeder::class,
                CanexusSampleDataSeeder::class,
            ]);
        }
    }
}
