<?php

namespace Database\Seeders;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use Illuminate\Database\Seeder;

class StockTransactionTypeSeeder extends Seeder
{
    public function run(): void
    {
        $category = MasterDataCategory::firstOrCreate(
            ['key' => 'stock-transaction-type'],
            [
                'name' => 'Stock Transaction Type',
                'description' => 'Types of stock transactions recorded by factories.',
                'sort_order' => 10,
                'is_active' => true,
            ]
        );

        MasterDataItem::firstOrCreate(
            [
                'master_data_category_id' => $category->id,
                'key' => 'incoming_delivery',
            ],
            [
                'value' => 'Incoming Delivery',
                'label' => 'Incoming Delivery',
                'description' => 'Sugarcane received by a factory from a recorded delivery.',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );
    }
}
