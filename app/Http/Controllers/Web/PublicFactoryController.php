<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FactoryService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\Factory;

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
            ->with('user.media')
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

        $filteredFactories = $factories->values();
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $factories = (new LengthAwarePaginator(
            $filteredFactories->forPage($currentPage, 6)->values(),
            $filteredFactories->count(),
            6,
            $currentPage
        ))->withQueryString();

        return view('public.factories.index', [
            'factories' => $factories,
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
            ->with('user.media')
            ->get()
            ->first(fn($item) => Str::slug($item->name) === $slug);

        abort_unless($factory, 404);

        return view('public.factories.show', compact('factory'));
    }

    public function profileImage(Factory $factory): StreamedResponse
    {
        abort_unless($factory->is_active, 404);

        $factory->loadMissing('user.media');
        $media = $factory->user?->profileImage();

        abort_unless(
            $media && Storage::disk('private')->exists($media->url),
            404
        );

        $response = Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            ['Cache-Control' => 'public, no-cache, max-age=60']
        );

        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
