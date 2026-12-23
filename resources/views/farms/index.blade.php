@extends('layouts.public')

@section('title', 'My Farms')
@section('description', 'Manage your registered sugarcane farms.')

@section('content')
    <section class="min-h-screen bg-[#F8F3E9] py-8 sm:py-10">
        <div class="mx-auto px-4 sm:px-6 lg:px-8" style="max-width: 1436px;">
            @php
                $farms = $farmservice?->getCollection() ?? collect();
                $areaSummary = $farms
                    ->groupBy(fn ($farm) => $farm->farm_size_unit ?: '')
                    ->map(function ($unitFarms, $unit) {
                        $unitLabel = $unit
                            ? \Illuminate\Support\Str::plural(ucfirst($unit))
                            : 'Units not specified';

                        $area = $unitFarms->sum(fn ($farm) => (float) $farm->farm_size);

                        return number_format($area, 2) . ' ' . $unitLabel;
                    })
                    ->implode(' · ');
                $pageExpectedYield = $farms->sum(fn ($farm) => (float) $farm->expected_yield);
                $varieties = $farms
                    ->pluck('cane_variety')
                    ->filter()
                    ->map(fn ($variety) => trim((string) $variety))
                    ->filter()
                    ->unique()
                    ->sort()
                    ->values();
            @endphp

            <div class="space-y-5">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 class="text-lg font-semibold tracking-tight text-slate-900">My farms</h1>
                        <p class="mt-1 text-sm text-slate-500">
                            Manage your farm information, yields, and registered locations for factory supply requests.
                        </p>
                    </div>

                    @can('create', \App\Models\Farm::class)
                        <a class="btn-primary shrink-0" href="{{ route('farms.create') }}">
                            <x-icon name="plus" class="h-4 w-4" />
                            Add farm
                        </a>
                    @endcan
                </div>

                <div class="grid gap-3 md:grid-cols-3">
                    <article class="surface-card p-4">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Total farms</p>
                        <p class="mt-2 text-2xl font-semibold text-slate-900">
                            {{ number_format($farmservice?->total() ?? 0) }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">Registered plots</p>
                    </article>

                    <article class="surface-card p-4">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Total farm area</p>
                        <p class="mt-2 text-2xl font-semibold text-slate-900">
                            {{ $areaSummary ?: '0.00' }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">Across plots on this page</p>
                    </article>

                    <article class="surface-card p-4">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Estimated yield</p>
                        <p class="mt-2 text-2xl font-semibold text-slate-900">
                            {{ number_format($pageExpectedYield, 2) }} Tons
                        </p>
                        <p class="mt-1 text-xs text-slate-500">Yield estimate on this page</p>
                    </article>
                </div>

                <div class="surface-card overflow-hidden">
                    <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-end">
                        <label class="relative block w-full sm:max-w-[15rem]">
                            <span class="sr-only">Search farms</span>
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input id="farm-search" type="search" placeholder="Search farms..."
                                class="input-control pl-9">
                        </label>

                        <label>
                            <span class="sr-only">Filter by cane variety</span>
                            <select id="farm-variety-filter" class="input-control min-w-40">
                                <option value="">Crop variety: All</option>
                                @foreach ($varieties as $variety)
                                    <option value="{{ strtolower($variety) }}">{{ $variety }}</option>
                                @endforeach
                            </select>
                        </label>

                    </div>

                    @if ($farms->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table id="farms-table" class="w-full min-w-[68rem] text-left">
                                <thead>
                                    <tr class="table-heading border-b border-slate-100">
                                        <th class="px-5 py-3.5 font-medium sm:px-6">Farm name</th>
                                        <th class="px-5 py-3.5 font-medium">Farm size</th>
                                        <th class="px-5 py-3.5 font-medium">Cane variety</th>
                                        <th class="px-5 py-3.5 font-medium">Expected yield</th>
                                        <th class="px-5 py-3.5 font-medium">Location</th>
                                        <th class="px-5 py-3.5 text-right font-medium">Actions</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($farms as $farm)
                                        @php
                                            $address = $farm->addresses->first();
                                            $township =
                                                $address?->street?->ward?->township ??
                                                ($address?->ward?->township ?? $address?->township);
                                            $region = $township?->district?->region;
                                            $ward = $address?->street?->ward ?? $address?->ward;
                                            $street = $address?->street;
                                            $locationName = collect([
                                                $street?->name,
                                                $ward?->name,
                                                $township?->name,
                                                $region?->name,
                                            ])
                                                ->filter()
                                                ->implode(', ');
                                            $latitude = $address?->latitude;
                                            $longitude = $address?->longitude;
                                            $hasCoordinates = $latitude !== null && $longitude !== null;
                                            $coordinates = $hasCoordinates
                                                ? number_format(abs((float) $latitude), 4) .
                                                    '° ' .
                                                    ((float) $latitude >= 0 ? 'N' : 'S') .
                                                    ', ' .
                                                    number_format(abs((float) $longitude), 4) .
                                                    '° ' .
                                                    ((float) $longitude >= 0 ? 'E' : 'W')
                                                : null;
                                            $mapUrl = $hasCoordinates
                                                ? 'https://www.google.com/maps/search/?api=1&query=' .
                                                    urlencode($latitude . ',' . $longitude)
                                                : null;
                                            $searchText = strtolower(
                                                implode(
                                                    ' ',
                                                    array_filter([
                                                        $farm->farm_name,
                                                        $farm->farm_size,
                                                        $farm->cane_variety,
                                                        $farm->expected_yield,
                                                        $farm->farm_size_unit,
                                                        $locationName,
                                                        $address?->address_line,
                                                    ]),
                                                ),
                                            );
                                        @endphp

                                        <tr class="hover:bg-slate-50/70" data-farm-row
                                            data-search="{{ $searchText }}"
                                            data-variety="{{ strtolower((string) $farm->cane_variety) }}">
                                            <td class="px-5 py-4 sm:px-6">
                                                <p class="text-sm font-semibold text-slate-800">{{ $farm->farm_name }}</p>
                                                <p class="mt-1 text-xs text-slate-500">
                                                    Registered {{ $farm->created_at?->format('M d, Y') ?? 'date unavailable' }}
                                                </p>
                                            </td>

                                            <td class="px-5 py-4 text-sm text-slate-700">
                                                @if ($farm->farm_size !== null)
                                                    {{ number_format((float) $farm->farm_size, 2) }}
                                                    {{ \Illuminate\Support\Str::plural(ucfirst($farm->farm_size_unit ?? 'unit')) }}
                                                @else
                                                    <span class="text-slate-400">Not specified</span>
                                                @endif
                                            </td>

                                            <td class="px-5 py-4 text-sm text-slate-700">
                                                {{ $farm->cane_variety ?: 'Not specified' }}
                                            </td>

                                            <td class="px-5 py-4 text-sm text-slate-700">
                                                @if ($farm->expected_yield !== null)
                                                    {{ number_format((float) $farm->expected_yield, 2) }} Tons
                                                @else
                                                    <span class="text-slate-400">Not specified</span>
                                                @endif
                                            </td>

                                            <td class="px-5 py-4">
                                                <p class="text-sm font-medium text-slate-700">
                                                    {{ $locationName ?: ($address?->address_line ?: 'Location not available') }}
                                                </p>
                                                @if ($coordinates)
                                                    <p class="mt-1 text-xs text-slate-500">{{ $coordinates }}</p>
                                                    <a href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer"
                                                        class="mt-1 inline-block text-xs font-medium text-[#94702F] underline underline-offset-2 hover:text-[#755720]">
                                                        View map
                                                    </a>
                                                @elseif ($address?->address_line && $locationName)
                                                    <p class="mt-1 max-w-xs truncate text-xs text-slate-400">
                                                        {{ $address->address_line }}
                                                    </p>
                                                @endif
                                            </td>

                                            <td class="px-5 py-4">
                                                <div class="flex items-center justify-end gap-1.5">
                                                    @can('update', $farm)
                                                        <a class="icon-button" href="{{ route('farms.edit', $farm->id) }}"
                                                            aria-label="Edit farm">
                                                            <x-icon name="pencil" class="h-4 w-4" />
                                                        </a>
                                                    @endcan

                                                    @can('delete', $farm)
                                                        <x-crud.delete-button :action="route('farms.destroy', $farm->id)" title="Delete farm?"
                                                            :message="'Are you sure you want to delete ' . $farm->farm_name . '?'" :aria-label="'Delete ' . $farm->farm_name" />
                                                    @endcan
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr id="farm-filter-empty" hidden>
                                        <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">
                                            No farms match your search.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                            {{ $farmservice->links() }}
                        </div>
                    @else
                        <div class="px-6 py-16 text-center">
                            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                                <x-icon name="sprout" class="h-6 w-6" />
                            </span>
                            <h2 class="mt-4 text-sm font-semibold text-slate-900">No farms registered yet</h2>
                            <p class="mt-1 text-sm text-slate-500">Register your first farm to get started.</p>

                            @can('create', \App\Models\Farm::class)
                                <a class="btn-primary mt-5" href="{{ route('farms.create') }}">
                                    <x-icon name="plus" class="h-4 w-4" />
                                    Add your first farm
                                </a>
                            @endcan
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const table = document.getElementById('farms-table');
            if (!table) return;

            const search = document.getElementById('farm-search');
            const varietyFilter = document.getElementById('farm-variety-filter');
            const emptyRow = document.getElementById('farm-filter-empty');
            const farmRows = Array.from(table.querySelectorAll('[data-farm-row]'));

            const filterRows = () => {
                const searchTerm = search.value.trim().toLowerCase();
                const selectedVariety = varietyFilter.value;
                let visibleRows = 0;

                farmRows.forEach((row) => {
                    const matchesSearch = row.dataset.search.includes(searchTerm);
                    const matchesVariety = !selectedVariety || row.dataset.variety === selectedVariety;
                    row.hidden = !(matchesSearch && matchesVariety);
                    if (!row.hidden) visibleRows += 1;
                });

                emptyRow.hidden = visibleRows > 0;
            };

            search.addEventListener('input', filterRows);
            varietyFilter.addEventListener('change', filterRows);
        })();
    </script>
@endpush
