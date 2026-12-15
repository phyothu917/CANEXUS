<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $category = DB::table('master_data_categories')
            ->where('key', 'trip-status')
            ->first();

        $categoryId = $category?->id ?? DB::table('master_data_categories')->insertGetId([
            'key' => 'trip-status',
            'name' => 'Trip Status',
            'description' => 'Statuses used to track sugarcane transportation trips.',
            'sort_order' => 9,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $status = DB::table('master_data_items')
            ->where('master_data_category_id', $categoryId)
            ->where('key', 'arrived')
            ->first();

        $values = [
            'value' => 'Arrived / Collected',
            'label' => 'Arrived / Collected',
            'description' => null,
            'sort_order' => 4,
            'is_active' => true,
            'updated_at' => $now,
        ];

        if ($status) {
            DB::table('master_data_items')
                ->where('id', $status->id)
                ->update($values);

            $this->updateLaterStatusOrder($categoryId);
            return;
        }

        DB::table('master_data_items')->insert($values + [
            'master_data_category_id' => $categoryId,
            'key' => 'arrived',
            'created_at' => $now,
        ]);

        $this->updateLaterStatusOrder($categoryId);
    }

    public function down(): void
    {
        $statusId = DB::table('master_data_items')
            ->join(
                'master_data_categories',
                'master_data_categories.id',
                '=',
                'master_data_items.master_data_category_id'
            )
            ->where('master_data_categories.key', 'trip-status')
            ->where('master_data_items.key', 'arrived')
            ->value('master_data_items.id');

        if (! $statusId) {
            return;
        }

        $usedByTrips = DB::table('trip_assignments')
            ->where('status_id', $statusId)
            ->exists();
        $usedByHistory = DB::table('trip_status_history')
            ->where('new_status_id', $statusId)
            ->orWhere('previous_status_id', $statusId)
            ->exists();

        if ($usedByTrips || $usedByHistory) {
            throw new \RuntimeException('Cannot remove the arrived trip status while trip records use it.');
        }

        DB::table('master_data_items')->where('id', $statusId)->delete();
    }

    private function updateLaterStatusOrder(?int $categoryId): void
    {
        foreach (['delivered' => 5, 'cancelled' => 6, 'failed' => 7] as $key => $sortOrder) {
            DB::table('master_data_items')
                ->where('master_data_category_id', $categoryId)
                ->where('key', $key)
                ->update(['sort_order' => $sortOrder]);
        }
    }
};
