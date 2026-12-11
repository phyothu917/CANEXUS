<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FactoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PublicFactoryController extends Controller
{
    public function __construct(FactoryService $factoryService)
    {
        parent::__construct($factoryService);
    }

    public function directory(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        $allFactories = $this->service->query()
            ->where('is_active', true)
            ->latest()
            ->get();
        $factories = $allFactories;
        $search = trim($validated['search'] ?? '');
        $region = $validated['region'] ?? '';
        $location = $validated['location'] ?? '';

        if ($search !== '') {
            $term = mb_strtolower($search);

            $factories = $factories->filter(function ($factory) use ($term) {
                $region = $factory->procurementAreas->firstWhere('is_active', true)?->region;

                return str_contains(mb_strtolower($factory->name), $term)
                    || str_contains(mb_strtolower($factory->description ?? ''), $term)
                    || str_contains(mb_strtolower($region?->name ?? ''), $term);
            });
        }

        if ($region !== '') {
            $factories = $factories->filter(
                fn($factory) => ($factory->procurementAreas->firstWhere('is_active', true)?->region?->name ?? '') === $region
            );
        }

        if ($location !== '') {
            $factories = $factories->filter(
                fn($factory) => ($factory->address?->township?->name
                    ?? $factory->address?->ward?->township?->name
                    ?? $factory->address?->street?->ward?->township?->name
                    ?? '') === $location
            );
        }

        $regions = $allFactories
            ->map(fn($factory) => $factory->procurementAreas->firstWhere('is_active', true)?->region?->name)
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $locations = $allFactories
            ->map(fn($factory) => $factory->address?->street?->ward?->township?->name
                ?? $factory->address?->ward?->township?->name
                ?? $factory->address?->township?->name)
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('public.factories.index', [
            'factories' => $factories->values(),
            'totalFactories' => $allFactories->count(),
            'regions' => $regions,
            'locations' => $locations,
            'search' => $search,
            'selectedRegion' => $region,
            'selectedLocation' => $location,
        ]);
    }

    public function details(string $slug)
    {
        $factory = $this->service->query()
            ->where('is_active', true)
            ->get()
            ->first(fn($item) => Str::slug($item->name) === $slug);

        abort_unless($factory, 404);

        return view('public.factories.show', compact('factory'));
    }
}
