<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STATUSES = [
        'pending' => ['Pending', 'Pending'],
        'accepted' => ['Accepted', 'Approved'],
        'rejected' => ['Rejected', 'Rejected'],
        'cancelled' => ['Cancelled', 'Cancelled'],
    ];

    public function up(): void
    {
        $this->ensureExistingStatusesAreKnown();
        $statusIds = $this->ensureStatusItems();

        if (! Schema::hasColumn('supply_requests', 'status_id')) {
            Schema::table('supply_requests', function (Blueprint $table) use ($statusIds) {
                $table->foreignId('status_id')
                    ->default($statusIds['pending'])
                    ->after('status')
                    ->constrained('master_data_items')
                    ->restrictOnDelete();
            });
        }

        $addPreviousStatusId = ! Schema::hasColumn('supply_request_status_history', 'previous_status_id');
        $addNewStatusId = ! Schema::hasColumn('supply_request_status_history', 'new_status_id');

        if ($addPreviousStatusId || $addNewStatusId) {
            Schema::table('supply_request_status_history', function (Blueprint $table) use (
                $statusIds,
                $addPreviousStatusId,
                $addNewStatusId
            ) {
                if ($addPreviousStatusId) {
                    $table->foreignId('previous_status_id')
                        ->nullable()
                        ->after('previous_status')
                        ->constrained('master_data_items')
                        ->restrictOnDelete();
                }

                if ($addNewStatusId) {
                    $table->foreignId('new_status_id')
                        ->default($statusIds['pending'])
                        ->after('new_status')
                        ->constrained('master_data_items')
                        ->restrictOnDelete();
                }
            });
        }

        foreach (self::STATUSES as $key => $_labels) {
            DB::table('supply_requests')
                ->where('status', $key)
                ->update(['status_id' => $statusIds[$key]]);
            DB::table('supply_request_status_history')
                ->where('new_status', $key)
                ->update(['new_status_id' => $statusIds[$key]]);
            DB::table('supply_request_status_history')
                ->where('previous_status', $key)
                ->update(['previous_status_id' => $statusIds[$key]]);
        }

        $addFarmerStatusIndex = ! $this->hasIndex('supply_requests', 'supply_requests_farmer_id_status_id_index');
        $addFactoryStatusIndex = ! $this->hasIndex('supply_requests', 'supply_requests_factory_id_status_id_index');

        if ($addFarmerStatusIndex || $addFactoryStatusIndex) {
            Schema::table('supply_requests', function (Blueprint $table) use (
                $addFarmerStatusIndex,
                $addFactoryStatusIndex
            ) {
                if ($addFarmerStatusIndex) {
                    $table->index(['farmer_id', 'status_id']);
                }

                if ($addFactoryStatusIndex) {
                    $table->index(['factory_id', 'status_id']);
                }
            });
        }

        foreach ([
            'supply_requests_farmer_id_status_index',
            'supply_requests_factory_id_status_index',
        ] as $index) {
            if ($this->hasIndex('supply_requests', $index)) {
                Schema::table('supply_requests', function (Blueprint $table) use ($index) {
                    $table->dropIndex($index);
                });
            }
        }

        if (Schema::hasColumn('supply_requests', 'status')) {
            Schema::table('supply_requests', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }

        $historyColumns = array_values(array_filter(
            ['previous_status', 'new_status'],
            fn (string $column): bool => Schema::hasColumn('supply_request_status_history', $column)
        ));

        if ($historyColumns !== []) {
            Schema::table('supply_request_status_history', function (Blueprint $table) use ($historyColumns) {
                $table->dropColumn($historyColumns);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('supply_requests', 'status')) {
            Schema::table('supply_requests', function (Blueprint $table) {
                $table->string('status')->default('pending')->after('status_id');
            });
        }

        $addPreviousStatus = ! Schema::hasColumn('supply_request_status_history', 'previous_status');
        $addNewStatus = ! Schema::hasColumn('supply_request_status_history', 'new_status');

        if ($addPreviousStatus || $addNewStatus) {
            Schema::table('supply_request_status_history', function (Blueprint $table) use (
                $addPreviousStatus,
                $addNewStatus
            ) {
                if ($addPreviousStatus) {
                    $table->string('previous_status', 50)->nullable()->after('previous_status_id');
                }

                if ($addNewStatus) {
                    $table->string('new_status', 50)->default('pending')->after('new_status_id');
                }
            });
        }

        $statusKeys = $this->statusKeysById();

        foreach ($statusKeys as $id => $key) {
            DB::table('supply_requests')->where('status_id', $id)->update(['status' => $key]);
            DB::table('supply_request_status_history')
                ->where('new_status_id', $id)
                ->update(['new_status' => $key]);
            DB::table('supply_request_status_history')
                ->where('previous_status_id', $id)
                ->update(['previous_status' => $key]);
        }

        Schema::table('supply_requests', function (Blueprint $table) {
            $table->index(['farmer_id', 'status']);
            $table->index(['factory_id', 'status']);
        });

        foreach ([
            'supply_requests_farmer_id_status_id_index',
            'supply_requests_factory_id_status_id_index',
        ] as $index) {
            if ($this->hasIndex('supply_requests', $index)) {
                Schema::table('supply_requests', function (Blueprint $table) use ($index) {
                    $table->dropIndex($index);
                });
            }
        }

        if (Schema::hasColumn('supply_requests', 'status_id')) {
            Schema::table('supply_requests', function (Blueprint $table) {
                $table->dropConstrainedForeignId('status_id');
            });
        }

        Schema::table('supply_request_status_history', function (Blueprint $table) {
            $table->dropConstrainedForeignId('previous_status_id');
            $table->dropConstrainedForeignId('new_status_id');
        });
    }

    private function ensureStatusItems(): array
    {
        $now = now();
        $category = DB::table('master_data_categories')
            ->where('key', 'supply-request-status')
            ->first();

        $categoryId = $category?->id ?? DB::table('master_data_categories')->insertGetId([
            'key' => 'supply-request-status',
            'name' => 'Supply Request Status',
            'description' => 'Statuses used to track farmer supply requests.',
            'sort_order' => 10,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $statusIds = [];

        foreach (self::STATUSES as $key => [$value, $label]) {
            $item = DB::table('master_data_items')
                ->where('master_data_category_id', $categoryId)
                ->where('key', $key)
                ->first();

            $statusIds[$key] = $item?->id ?? DB::table('master_data_items')->insertGetId([
                'master_data_category_id' => $categoryId,
                'key' => $key,
                'value' => $value,
                'label' => $label,
                'description' => null,
                'sort_order' => count($statusIds) + 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $statusIds;
    }

    private function ensureExistingStatusesAreKnown(): void
    {
        $unknownRequestStatus = Schema::hasColumn('supply_requests', 'status')
            ? DB::table('supply_requests')
                ->whereNotIn('status', array_keys(self::STATUSES))
                ->value('status')
            : null;
        $unknownHistoryStatus = null;

        if (
            Schema::hasColumn('supply_request_status_history', 'previous_status')
            && Schema::hasColumn('supply_request_status_history', 'new_status')
        ) {
            $unknownHistoryStatus = DB::table('supply_request_status_history')
                ->where(function ($query) {
                    $query->whereNotNull('previous_status')
                        ->whereNotIn('previous_status', array_keys(self::STATUSES));
                })
                ->orWhereNotIn('new_status', array_keys(self::STATUSES))
                ->value('new_status');
        }

        if ($unknownRequestStatus !== null || $unknownHistoryStatus !== null) {
            throw new RuntimeException('Supply Request data contains an unknown status; status migration was stopped.');
        }
    }

    private function statusKeysById(): array
    {
        return DB::table('master_data_items')
            ->join(
                'master_data_categories',
                'master_data_categories.id',
                '=',
                'master_data_items.master_data_category_id'
            )
            ->where('master_data_categories.key', 'supply-request-status')
            ->pluck('master_data_items.key', 'master_data_items.id')
            ->all();
    }

    private function hasIndex(string $table, string $index): bool
    {
        return collect(Schema::getIndexes($table))->contains(
            fn (array $indexData): bool => strtolower($indexData['name']) === strtolower($index)
        );
    }
};
