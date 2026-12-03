<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Region;
use App\Models\Township;
use App\Models\Ward;
use App\Models\Street;
use App\Models\Village;
use Illuminate\Http\JsonResponse;

class AddressLocationController extends Controller
{
    public function regions(int $country): JsonResponse
    {
        return response()->json(
            Region::where('country_id', $country)
                ->orderBy('name')
                ->get(['id', 'name', 'name_local'])
        );
    }

    public function townships(int $region): JsonResponse
    {
        return response()->json(
            Township::where('region_id', $region)
                ->orderBy('name')
                ->get(['id', 'name', 'name_local'])
        );
    }

    public function wards(int $township): JsonResponse
    {
        return response()->json(
            Ward::where('township_id', $township)
                ->orderBy('name')
                ->get(['id', 'name', 'name_local', 'postal_code'])
        );
    }

    public function streets(int $ward): JsonResponse
    {
        return response()->json(
            Street::where('ward_id', $ward)
                ->orderBy('name')
                ->get(['id', 'name', 'name_local'])
        );
    }

    public function villages(int $township): JsonResponse
    {
        return response()->json(
            Village::where('township_id', $township)
                ->orderBy('name')
                ->get(['id', 'name', 'name_local'])
        );
    }
}
