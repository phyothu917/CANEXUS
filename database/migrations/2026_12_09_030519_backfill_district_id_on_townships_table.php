
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    public function up(): void
    {
        $datasetPath = database_path('data/myanmar-administrative-divisions.json');

        if (!File::exists($datasetPath)) {
            throw new RuntimeException(
                'Myanmar administrative divisions dataset was not found.'
            );
        }

        $dataset = json_decode(
            File::get($datasetPath),
            true,
            512,
            JSON_THROW_ON_ERROR
        )['data'];

        $districts = DB::table('districts')
            ->pluck('id', 'source_id');

        $townships = DB::table('townships')
            ->pluck('id', 'source_id');

        $missingDistricts = [];
        $missingTownships = [];
        $updates = [];

        foreach ($dataset['district'] as $district) {
            if (!$districts->has($district['id'])) {
                $missingDistricts[] = $district['id'];
            }
        }

        foreach ($dataset['township'] as $township) {
            $townshipSourceId = $township['id'];
            $districtSourceId = $township['parent_id'];

            if (!$townships->has($townshipSourceId)) {
                $missingTownships[] = $townshipSourceId;
                continue;
            }

            if (!$districts->has($districtSourceId)) {
                $missingDistricts[] = $districtSourceId;
                continue;
            }

            $updates[] = [
                'township_id' => $townships[$townshipSourceId],
                'district_id' => $districts[$districtSourceId],
            ];
        }
        if (
            count($missingDistricts) > 0 ||
            count($missingTownships) > 0 ||
            count($updates) !== count($dataset['township']) ||
            count($updates) !== $townships->count()
        ) {
            throw new \RuntimeException(
                'Township district backfill validation failed. ' .
                    'Missing districts: ' . count($missingDistricts) .
                    '; missing townships: ' . count($missingTownships) .
                    '; mapped townships: ' . count($updates) .
                    '; database townships: ' . $townships->count()
            );
        }

        DB::transaction(function () use ($updates) {
            foreach (array_chunk($updates, 100) as $chunk) {
                foreach ($chunk as $update) {
                    DB::table('townships')
                        ->where('id', $update['township_id'])
                        ->update([
                            'district_id' => $update['district_id'],
                        ]);
                }
            }

            $unmappedCount = DB::table('townships')
                ->whereNull('district_id')
                ->count();

            if ($unmappedCount !== 0) {
                throw new \RuntimeException(
                    "Township district backfill incomplete: {$unmappedCount} records remain unmapped."
                );
            }
        });
    }

    public function down(): void
    {
        DB::table('townships')->update([
            'district_id' => null,
        ]);
    }
};
