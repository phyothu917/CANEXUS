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

        $totalAcceptedTons = array_sum($acceptedCaneTons);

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

        $initialTab = in_array(request('tab'), ['seasons', 'prices', 'capacity'], true)
            ? request('tab')
            : 'seasons';
    @endphp

    <section aria-labelledby="procurement-heading" class="space-y-6">
        {{-- Page Header --}}
        <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-medium text-slate-600 shadow-sm">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#344054]"></span>
                    <span>{{ now()->format('l, F j, Y') }}</span>
                </div>
                <h1 id="procurement-heading" class="mt-3 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Procurement Management
                </h1>
                <p class="mt-1.5 text-sm text-slate-500">
                    Oversee procurement seasons, published cane purchasing prices, and factory intake capacity.
                </p>
            </div>
        </header>

        {{-- KPI Summary Grid --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Seasons --}}
            <article class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-amber-200 hover:shadow-md">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Procurement Seasons
                        </p>
                        <p class="mt-2.5 text-3xl font-bold tracking-tight text-slate-900">
                            {{ number_format($seasons->count()) }}
                        </p>
                    </div>
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-500/15 transition-colors group-hover:bg-amber-500 group-hover:text-white">
                        <x-icon name="calendar-days" class="h-5 w-5" />
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500">Configured factory seasons</p>
            </article>

            {{-- Cane Prices --}}
            <article class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Cane Prices
                        </p>
                        <p class="mt-2.5 text-3xl font-bold tracking-tight text-slate-900">
                            {{ number_format($canePrices->count()) }}
                        </p>
                    </div>
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-500/15 transition-colors group-hover:bg-emerald-500 group-hover:text-white">
                        <x-icon name="badge-dollar-sign" class="h-5 w-5" />
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500">Published purchasing rates</p>
            </article>

            {{-- Capacity Changes --}}
            <article class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-sky-200 hover:shadow-md">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Capacity Changes
                        </p>
                        <p class="mt-2.5 text-3xl font-bold tracking-tight text-slate-900">
                            {{ number_format($capacityChanges->count()) }}
                        </p>
                    </div>
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-inset ring-sky-500/15 transition-colors group-hover:bg-sky-500 group-hover:text-white">
                        <x-icon name="gauge" class="h-5 w-5" />
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500">Recorded adjustment history</p>
            </article>

            {{-- Total Accepted Cane --}}
            <article class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Accepted Cane
                        </p>
                        <p class="mt-2.5 text-3xl font-bold tracking-tight text-slate-900">
                            {{ number_format($totalAcceptedTons, 2) }}
                            <span class="text-sm font-medium text-slate-500">tons</span>
                        </p>
                    </div>
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-500/15 transition-colors group-hover:bg-indigo-500 group-hover:text-white">
                        <x-icon name="scale" class="h-5 w-5" />
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500">Across {{ number_format($acceptedRequests->count()) }} accepted requests</p>
            </article>
        </div>

        {{-- Tabbed Workspace --}}
        <div
            x-data="{
                activeTab: '{{ $initialTab }}',
                setTab(tab) {
                    this.activeTab = tab;
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', tab);
                    window.history.replaceState({}, '', url);
                }
            }"
            class="space-y-5"
        >
            {{-- Segmented Tab Navigation --}}
            <div class="overflow-x-auto rounded-2xl border border-slate-200/80 bg-white p-1.5 shadow-sm">
                <nav class="flex min-w-max items-center gap-1.5" aria-label="Procurement sections" role="tablist">
                    @foreach ([
                        'seasons' => ['Procurement Seasons', 'calendar-days', $seasons->count()],
                        'prices' => ['Cane Purchasing Prices', 'badge-dollar-sign', $canePrices->count()],
                        'capacity' => ['Seasonal Capacity', 'gauge', $capacityChanges->count()],
                    ] as $tab => [$label, $icon, $count])
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="activeTab === '{{ $tab }}'"
                            @click="setTab('{{ $tab }}')"
                            :class="activeTab === '{{ $tab }}'
                                ? 'bg-[#344054] text-white shadow-sm'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                            class="flex flex-1 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-medium transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#344054] focus-visible:ring-offset-1"
                        >
                            <x-icon name="{{ $icon }}" class="h-4 w-4 shrink-0" />
                            <span>{{ $label }}</span>
                            <span
                                :class="activeTab === '{{ $tab }}'
                                    ? 'bg-white/20 text-white'
                                    : 'bg-slate-100 text-slate-600'"
                                class="ml-0.5 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums transition-colors"
                            >
                                {{ number_format($count) }}
                            </span>
                        </button>
                    @endforeach
                </nav>
            </div>

            {{-- Tab Panels --}}
            <div class="relative">
                <div
                    x-show="activeTab === 'seasons'"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-cloak
                    role="tabpanel"
                >
                    @include('factory.procurement._seasons', ['seasons' => $seasons])
                </div>

                <div
                    x-show="activeTab === 'prices'"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-cloak
                    role="tabpanel"
                >
                    @include('factory.procurement._cane-prices', ['canePrices' => $canePrices])
                </div>

                <div
                    x-show="activeTab === 'capacity'"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-cloak
                    role="tabpanel"
                >
                    @include('factory.procurement._capacity', [
                        'seasons' => $seasons,
                        'capacityChanges' => $capacityChanges,
                        'acceptedCaneTons' => $acceptedCaneTons,
                        'acceptedRequests' => $acceptedRequests,
                    ])
                </div>
            </div>
        </div>
    </section>
@endsection
