<?php

namespace Database\Seeders;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use Illuminate\Database\Seeder;

class TripStatusSeeder extends Seeder
{
    public function run(): void
    {
        $category = MasterDataCategory::firstOrCreate(
            ['key' => 'trip-status'],
            [
                'name' => 'Trip Status',
                'description' => 'Statuses used to track sugarcane transportation trips.',
                'sort_order' => 9,
                'is_active' => true,
            ]
        );

        $statuses = [
            [
                'key' => 'pending',
                'value' => 'Pending',
                'label' => 'Pending',
            ],
            [
                'key' => 'assigned',
                'value' => 'Assigned',
                'label' => 'Assigned',
            ],
            [
                'key' => 'in_transit',
                'value' => 'In Transit',
                'label' => 'In Transit',
            ],
            [
                'key' => 'arrived',
                'value' => 'Arrived / Collected',
                'label' => 'Arrived / Collected',
            ],
            [
                'key' => 'delivered',
                'value' => 'Delivered',
                'label' => 'Delivered',
            ],
            [
                'key' => 'cancelled',
                'value' => 'Cancelled',
                'label' => 'Cancelled',
            ],
            [
                'key' => 'failed',
                'value' => 'Failed',
                'label' => 'Failed',
            ],
        ];

        foreach ($statuses as $index => $status) {
            MasterDataItem::firstOrCreate(
                [
                    'master_data_category_id' => $category->id,
                    'key' => $status['key'],
                ],
                [
                    'value' => $status['value'],
                    'label' => $status['label'],
                    'description' => null,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );
        }
    }
}
