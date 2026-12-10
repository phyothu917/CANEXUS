<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class MyanmarAdministrativeDivisionSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/myanmar-administrative-divisions.json');

        if (! is_file($path)) {
            throw new RuntimeException(
                "Dataset not found at {$path}. Download the official Open Admin Data JSON before seeding."
            );
        }

        $payload = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $data = $payload['data'] ?? null;

        if (! is_array($data)) {
            throw new RuntimeException('Unexpected dataset structure: expected a top-level data object.');
        }

        $regions = $data['region'] ?? [];
        $districts = $data['district'] ?? [];
        $townships = $data['township'] ?? [];
        $wards = $data['ward'] ?? [];

        $actual = [
            'region' => count($regions),
            'district' => count($districts),
            'township' => count($townships),
            'ward' => count($wards),
        ];

        $expected = [
            'region' => 15,
            'district' => 77,
            'township' => 491,
            'ward' => 17043,
        ];

        if ($actual !== $expected) {
            throw new RuntimeException(
                'Dataset count validation failed. Expected '
                    . json_encode($expected)
                    . ' but received '
                    . json_encode($actual)
            );
        }

        DB::transaction(function () use ($regions, $districts, $townships, $wards): void {
            DB::table('countries')->updateOrInsert(
                ['iso2' => 'MM'],
                [
                    'iso3' => 'MMR',
                    'name' => 'Myanmar',
                    'name_local' => 'မြန်မာ',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            $countryId = DB::table('countries')
                ->where('iso2', 'MM')
                ->value('id');

            $this->importLevel('regions', $regions, 'country_id', $countryId);
            $this->importLevel('districts', $districts, 'region_id');
            $this->importLevel('townships', $townships, 'district_id');
            $this->importLevel('wards', $wards, 'township_id');
        });
    }

    private function importLevel(
        string $table,
        array $records,
        string $parentColumn,
        ?int $fixedParentId = null,
        string $parentValueColumn = 'id'
    ): void {
        // Only include coordinates when the destination table supports them.
        $hasCoordinates = Schema::hasColumn($table, 'latitude')
            && Schema::hasColumn($table, 'longitude');

        foreach (array_chunk($records, 500) as $chunk) {
            $rows = [];

            foreach ($chunk as $record) {
                $parentId = $fixedParentId;
                $parentRegionId = null;

                if ($fixedParentId === null) {
                    $parentSourceId = $record['parent_id'] ?? null;

                    if (! $parentSourceId) {
                        throw new RuntimeException(
                            "Missing parent_id for {$table} record {$record['id']}."
                        );
                    }

                    $parentTable = match ($table) {
                        'districts' => 'regions',
                        'townships' => 'districts',
                        'wards' => 'townships',
                        default => throw new RuntimeException("Unsupported table {$table}."),
                    };

                    if ($table === 'townships') {
                        $parentRecord = DB::table($parentTable)
                            ->where('source_id', $parentSourceId)
                            ->first(['id', 'region_id']);

                        $parentId = $parentRecord?->id;
                        $parentRegionId = $parentRecord?->region_id;
                    } else {
                        $parentId = DB::table($parentTable)
                            ->where('source_id', $parentSourceId)
                            ->value($parentValueColumn);
                    }

                    if (! $parentId) {
                        throw new RuntimeException(
                            "Parent {$parentSourceId} not found for {$record['id']}."
                        );
                    }

                    if ($table === 'townships' && ! $parentRegionId) {
                        throw new RuntimeException(
                            "Parent district {$parentSourceId} has no region_id for township {$record['id']}."
                        );
                    }
                }

                $row = [
                    'source_id' => $record['id'],
                    $parentColumn => $parentId,
                    'name' => $record['name_en'] ?? $record['name_local'],
                    'name_local' => $record['name_local'] ?? null,
                    'slug' => $record['slug'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                // Preserve the legacy region_id while the application
                // transitions to the district-based hierarchy.
                if ($table === 'townships') {
                    $row['region_id'] = $parentRegionId;
                }

                if ($hasCoordinates) {
                    $row['latitude'] = $record['lat'] ?? null;
                    $row['longitude'] = $record['lon'] ?? null;
                }

                if ($table === 'wards') {
                    $row['postal_code'] = isset($record['postal_code'])
                        ? (string) $record['postal_code']
                        : null;
                }

                $rows[] = $row;
            }

            if (empty($rows)) {
                continue;
            }

            DB::table($table)->upsert(
                $rows,
                ['source_id'],
                array_values(array_diff(
                    array_keys($rows[0]),
                    ['source_id', 'created_at']
                ))
            );
        }
    }
}
