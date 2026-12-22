@extends('layouts.app')

@section('title', 'Procurement Management')
@section('description', 'Manage factory procurement seasons, capacity and cane prices.')

@section('content')
    @php
        $factoryId = auth()->user()->factory?->id
            ?? auth()->user()->factoryMemberships()
                ->where('status', \App\Models\FactoryMembership::STATUS_ACTIVE)
                ->with('factory')
                ->latest()
                ->first()?->factory_id;

        $seasons = $seasons ?? \App\Models\ProcurementSeason::query()
            ->with(['factory', 'capacityChanges', 'canePrices'])
            ->where('factory_id', $factoryId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $canePrices = $canePrices ?? \App\Models\FactoryCanePrice::query()
            ->with(['procurementSeason', 'creator'])
            ->whereHas('procurementSeason', fn ($query) =>
                $query->where('factory_id', $factoryId)
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $capacityChanges = $capacityChanges ?? \App\Models\CapacityChangeHistory::query()
            ->with(['procurementSeason', 'changer'])
            ->whereHas('procurementSeason', fn ($query) =>
                $query->where('factory_id', $factoryId)
            )
            ->orderByDesc('created_at')
            ->get();

        $acceptedCaneTons = [];

        foreach ($seasons as $season) {
            $acceptedCaneTons[$season->id] = (float) \App\Models\SupplyRequest::query()
                ->where('procurement_season_id', $season->id)
                ->whereHas('statusItem', fn ($query) =>
                    $query->where('key', 'accepted')
                        ->whereHas('category', fn ($category) =>
                            $category->where('key', 'supply-request-status')
                        )
                )
                ->sum('accepted_quantity');
        }

        $acceptedRequests = \App\Models\SupplyRequest::query()
            ->with(['farmer', 'farm', 'procurementSeason'])
            ->where('factory_id', $factoryId)
            ->whereHas('statusItem', fn ($query) =>
                $query->where('key', 'accepted')
                    ->whereHas('category', fn ($category) =>
                        $category->where('key', 'supply-request-status')
                    )
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    @endphp

    <section aria-labelledby="procurement-heading">
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">{{ now()->format('l, F j, Y') }}</p>
                <h2 id="procurement-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    Procurement Management
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    Manage seasons, cane purchasing prices and capacity.
                </p>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article class="surface-card p-5">
                <p class="text-sm font-medium text-slate-500">Procurement Seasons</p>
                <p class="mt-3 text-3xl font-semibold text-slate-900">{{ number_format($seasons->count()) }}</p>
                <p class="mt-1 text-xs text-slate-500">Configured seasons</p>
            </article>
            <article class="surface-card p-5">
                <p class="text-sm font-medium text-slate-500">Cane Prices</p>
                <p class="mt-3 text-3xl font-semibold text-slate-900">{{ number_format($canePrices->count()) }}</p>
                <p class="mt-1 text-xs text-slate-500">Published price records</p>
            </article>
            <article class="surface-card p-5">
                <p class="text-sm font-medium text-slate-500">Capacity Changes</p>
                <p class="mt-3 text-3xl font-semibold text-slate-900">{{ number_format($capacityChanges->count()) }}</p>
                <p class="mt-1 text-xs text-slate-500">Adjustment history</p>
            </article>
        </div>

        <div class="mt-6 space-y-6"
            x-data="{ activeTab: '{{ in_array(request('tab'), ['seasons', 'prices', 'capacity'], true) ? request('tab') : 'seasons' }}' }">
            <div class="surface-card overflow-hidden">
                <div class="flex overflow-x-auto border-b border-slate-100 px-3 sm:px-5" aria-label="Procurement sections">
                    @foreach ([
                        'seasons' => ['Procurement Seasons', 'calendar-days'],
                        'prices' => ['Cane Purchasing Prices', 'badge-dollar-sign'],
                        'capacity' => ['Seasonal Capacity', 'gauge'],
                    ] as $tab => [$label, $icon])
                        <button type="button"
                            @click="activeTab = '{{ $tab }}'"
                            :class="activeTab === '{{ $tab }}'
                                ? 'border-amber-500 text-slate-900'
                                : 'border-transparent text-slate-500 hover:text-slate-800'"
                            class="flex shrink-0 items-center gap-2 border-b-2 px-4 py-4 text-sm font-medium">
                            <x-icon name="{{ $icon }}" class="h-4 w-4" />
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div x-show="activeTab === 'seasons'" x-cloak>
                @include('factory.procurement._seasons', ['seasons' => $seasons])
            </div>
            <div x-show="activeTab === 'prices'" x-cloak>
                @include('factory.procurement._cane-prices', ['canePrices' => $canePrices])
            </div>
            <div x-show="activeTab === 'capacity'" x-cloak>
                @include('factory.procurement._capacity', [
                    'seasons' => $seasons,
                    'capacityChanges' => $capacityChanges,
                    'acceptedCaneTons' => $acceptedCaneTons,
                    'acceptedRequests' => $acceptedRequests,
                ])
            </div>
        </div>
    </section>
@endsection
