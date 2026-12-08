<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PublicFactoryController extends Controller
{
    private function factories(): array
    {
        return config('sample_factories', []);
    }

    public function directory(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        $allFactories = collect($this->factories());
        $factories = $allFactories;
        $search = trim($validated['search'] ?? '');
        $region = $validated['region'] ?? '';
        $location = $validated['location'] ?? '';

        if ($search !== '') {
            $term = mb_strtolower($search);

            $factories = $factories->filter(function ($factory) use ($term) {
                return str_contains(mb_strtolower($factory['name']), $term)
                    || str_contains(mb_strtolower($factory['location']), $term)
                    || str_contains(mb_strtolower($factory['region']), $term);
            });
        }

        if ($region !== '') {
            $factories = $factories->filter(
                fn($factory) => $factory['region'] === $region
            );
        }

        if ($location !== '') {
            $factories = $factories->filter(
                fn($factory) => $factory['location'] === $location
            );
        }

        $regions = $allFactories
            ->pluck('region')
            ->unique()
            ->sort()
            ->values();

        $locations = $allFactories
            ->pluck('location')
            ->unique()
            ->sort()
            ->values();

        return view('public.factories.index', [
            'factories' => $factories->values(),
            'regions' => $regions,
            'locations' => $locations,
            'search' => $search,
            'selectedRegion' => $region,
            'selectedLocation' => $location,
        ]);
    }

    public function details(string $slug)
    {
        $factory = collect($this->factories())
            ->firstWhere('slug', $slug);

        abort_unless($factory, 404);

        return view('public.factories.show', compact('factory'));
    }
}
