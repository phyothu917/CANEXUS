@extends('layouts.public')

@section('title', 'Factory Directory')

@section('content')
    <section class="bg-[#F8F3E9]">
        <div class="mx-auto px-4 py-10 sm:px-6 sm:py-14 lg:px-8" style="max-width: 1436px;">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="max-w-3xl">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#A47C2D]">
                        CANEXUS FACTORY NETWORK
                    </p>
                    <h1 class="mt-3 text-3xl font-bold tracking-tight text-[#344054] sm:text-4xl">
                        Explore Sugar Factories
                    </h1>
                    <p class="mt-4 max-w-2xl text-sm leading-7 text-[#68717D] sm:text-base">
                        Find factory locations, review procurement availability and compare published capacity
                        and purchasing information.
                    </p>
                </div>

                <div class="rounded-xl border border-[#E8E0D1] bg-white px-5 py-4 shadow-sm">
                    <p class="text-xs font-medium text-[#81847F]">Factory network</p>
                    <p class="mt-1 text-2xl font-bold tracking-tight text-[#344054]">
                        {{ $locations->count() }}
                        <span class="text-sm font-semibold text-[#81847F]">locations</span>
                    </p>
                </div>
            </div>

            <div class="mt-8 rounded-2xl border border-[#E8E0D1] bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5">
                    <h2 class="text-base font-bold text-[#344054]">Find a factory</h2>
                    <p class="mt-1 text-sm text-[#81847F]">
                        Search by factory, township, or region, or choose a location below.
                    </p>
                </div>

                <form action="{{ route('factories.index') }}" method="GET"
                    class="flex w-full flex-col gap-4 lg:flex-row lg:flex-nowrap lg:items-end lg:gap-3"
                    style="align-items: flex-end;">
                    <div class="w-full min-w-0 lg:min-w-[220px] lg:flex-1">
                        <label for="search" class="mb-2 block text-sm font-semibold text-[#344054]">
                            Search factories
                        </label>
                        <input id="search" type="search" name="search" value="{{ $search }}"
                            placeholder="Factory name, township, or region"
                            class="w-full rounded-lg border border-[#DED3BF] bg-[#FCFAF5] px-4 py-3 text-sm text-[#344054] outline-none transition placeholder:text-[#A4A49E] focus:border-[#C49A45] focus:ring-2 focus:ring-[#C49A45]/20">
                    </div>

                    <div class="w-full min-w-0 lg:w-[180px] lg:flex-none">
                        <label for="region" class="mb-2 block text-sm font-semibold text-[#344054]">Region</label>
                        <select id="region" name="region"
                            class="w-full rounded-lg border border-[#DED3BF] bg-[#FCFAF5] px-4 py-3 text-sm text-[#344054] outline-none transition focus:border-[#C49A45] focus:ring-2 focus:ring-[#C49A45]/20">
                            <option value="">All regions</option>
                            @foreach ($regions as $item)
                                <option value="{{ $item }}" @selected($selectedRegion === $item)>
                                    {{ $item }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full min-w-0 lg:w-[180px] lg:flex-none">
                        <label for="location" class="mb-2 block text-sm font-semibold text-[#344054]">Location</label>
                        <select id="location" name="location"
                            class="w-full rounded-lg border border-[#DED3BF] bg-[#FCFAF5] px-4 py-3 text-sm text-[#344054] outline-none transition focus:border-[#C49A45] focus:ring-2 focus:ring-[#C49A45]/20">
                            <option value="">All locations</option>
                            @foreach ($locations as $item)
                                <option value="{{ $item }}" @selected($selectedLocation === $item)>
                                    {{ $item }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex w-full flex-col gap-2 sm:flex-row sm:justify-end lg:-ml-1.5 lg:w-auto lg:flex-none lg:gap-2">
                        <button type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-[#344054] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#A47C2D] sm:w-auto xl:min-w-[190px]"
                            style="height: 46px;">
                            <x-icon name="search" class="h-4 w-4" />
                            Search factories
                        </button>
                        <a href="{{ route('factories.index') }}"
                            class="inline-flex w-full items-center justify-center whitespace-nowrap rounded-lg border border-[#DED3BF] px-5 py-3 text-sm font-semibold text-[#596273] no-underline transition hover:bg-[#F8F3E9] hover:no-underline sm:w-auto xl:min-w-[140px]"
                            style="height: 46px;">
                            Clear filters
                        </a>
                    </div>
                </form>


            </div>

            <div class="mt-10 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-[#344054]">Participating Factories</h2>
                    <p class="mt-1 text-sm text-[#81847F]">
                        Showing {{ $factories->firstItem() ?? 0 }}-{{ $factories->lastItem() ?? 0 }}
                        of {{ $factories->total() }} registered factories
                    </p>
                </div>
                <span
                    class="inline-flex items-center gap-2 rounded-full bg-[#EFDEBB] px-3 py-1.5 text-xs font-semibold text-[#795B27]">
                    <x-icon name="factory" class="h-4 w-4" />
                    Factory profiles
                </span>
            </div>

            @if ($factories->isNotEmpty())
                <div class="mt-5 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($factories as $factory)
                        @php
                            $season = $factory->procurementSeasons->sortByDesc('starting_date')->first();
                            $price = $season ? $season->canePrices->sortByDesc('effective_from')->first() : null;
                            $price =
                                $price &&
                                $price->effective_from?->toDateString() <= now()->toDateString() &&
                                (!$price->effective_until ||
                                    $price->effective_until->toDateString() >= now()->toDateString())
                                    ? $price
                                    : null;
                            $capacity = (float) ($season?->total_capacity_tons ?? 0);
                            $procurementArea = $factory->procurementAreas->firstWhere('is_active', true);
                            $regionName = $procurementArea?->region?->name ?? 'Myanmar';
                            $township =
                                $factory->address?->street?->ward?->township ??
                                ($factory->address?->ward?->township ?? $factory->address?->township);
                            $locationName = $township?->name
                                ? $township->name . ' Township, ' . $regionName
                                : $regionName;
                            $profileMedia = $factory->user?->profileImage();
                            $seasonStatus =
                                $season?->procurementStatus() ?? \App\Models\ProcurementSeason::STATUS_NOT_ANNOUNCED;
                            $status = match ($seasonStatus) {
                                \App\Models\ProcurementSeason::STATUS_OPEN => 'Procurement Open',
                                \App\Models\ProcurementSeason::STATUS_UPCOMING => 'Coming Soon',
                                \App\Models\ProcurementSeason::STATUS_CLOSED => 'Season Closed',
                                \App\Models\ProcurementSeason::STATUS_CAPACITY_REACHED => 'Capacity Reached',
                                default => 'Not announced',
                            };
                            $statusClasses = match ($seasonStatus) {
                                \App\Models\ProcurementSeason::STATUS_OPEN => 'text-emerald-700',
                                \App\Models\ProcurementSeason::STATUS_UPCOMING => 'text-amber-700',
                                default => 'text-slate-700',
                            };
                            $statusDotClasses = match ($seasonStatus) {
                                \App\Models\ProcurementSeason::STATUS_OPEN => 'bg-emerald-500',
                                \App\Models\ProcurementSeason::STATUS_UPCOMING => 'bg-amber-500',
                                default => 'bg-slate-400',
                            };
                            $slug = \Illuminate\Support\Str::slug($factory->name);
                        @endphp

                        <article
                            class="group flex h-full flex-col overflow-hidden rounded-2xl border border-[#E8E0D1] bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-[#344054]/10">
                            <a href="{{ route('factories.show', $slug) }}"
                                class="relative block h-48 overflow-hidden bg-[#E5E0D6] no-underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-[-3px] focus-visible:outline-[#C49A45]"
                                aria-label="View {{ $factory->name }} details">
                                <img src="{{ $profileMedia ? route('factories.profile-image', ['factory' => $factory]) : asset('images/canexus-hero.jpg') }}"
                                    alt="{{ $factory->name }}"
                                    class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                                <div
                                    class="absolute inset-0 bg-gradient-to-t from-[#1E293B]/65 via-transparent to-[#1E293B]/10">
                                </div>
                                <span
                                    class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-full border border-white/50 bg-white/95 px-3 py-1.5 text-xs font-semibold {{ $statusClasses }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $statusDotClasses }}"></span>
                                    {{ $status }}
                                </span>
                                <span class="absolute bottom-4 left-4 text-sm font-semibold text-white">
                                    {{ $regionName }}
                                </span>
                            </a>

                            <div class="flex flex-1 flex-col p-5">
                                <h3
                                    class="text-lg font-bold leading-snug text-[#344054] transition group-hover:text-[#A47C2D]">
                                    {{ $factory->name }}
                                </h3>
                                <p class="mt-2 flex items-start gap-2 text-sm leading-5 text-[#81847F]">
                                    <x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-[#A47C2D]" />
                                    {{ $locationName }}
                                </p>
                                <p class="mt-3 line-clamp-2 text-sm leading-6 text-[#68717D]">
                                    {{ $factory->description ?: 'Registered sugarcane procurement factory.' }}
                                </p>

                                <div class="mt-5 grid grid-cols-2 gap-3 border-t border-[#EEE9DF] pt-4">
                                    <div>
                                        <p class="text-[11px] font-medium text-[#9A958A]">Cane price</p>
                                        <p class="mt-1 text-sm font-bold text-[#344054]">
                                            @if ($price)
                                                {{ number_format((int) ($price?->price_per_ton ?? 0)) }}
                                                <span class="text-[10px] font-medium text-[#81847F]">MMK / ton</span>
                                            @else
                                                Not announced
                                            @endif
                                        </p>
                                    </div>
                                    <div>
                                        <p class="text-[11px] font-medium text-[#9A958A]">Annual capacity</p>
                                        <p class="mt-1 text-sm font-bold text-[#344054]">
                                            {{ number_format($capacity, 2) }}
                                            <span class="text-[10px] font-medium text-[#81847F]">tons</span>
                                        </p>
                                    </div>
                                </div>

                                <a href="{{ route('factories.show', $slug) }}"
                                    class="mt-5 inline-flex items-center justify-between rounded-lg border border-[#E8E0D1] px-4 py-2.5 text-sm font-semibold text-[#8B6B2B] no-underline transition hover:border-[#C49A45] hover:bg-[#FCFAF5] hover:text-[#795B27] hover:no-underline">
                                    <span>Explore factory profile</span>
                                    <x-icon name="arrow-right" class="h-4 w-4 transition group-hover:translate-x-0.5" />
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="mt-8 rounded-2xl border border-dashed border-[#DED3BF] bg-white px-6 py-16 text-center">
                    <span
                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#F8F3E9] text-[#A47C2D]">
                        <x-icon name="search" class="h-5 w-5" />
                    </span>
                    <h3 class="mt-4 font-bold text-[#344054]">No factories found</h3>
                    <p class="mt-2 text-sm text-[#81847F]">
                        Try another name, township, region, or location.
                    </p>
                    <a href="{{ route('factories.index') }}"
                        class="mt-5 inline-flex items-center gap-2 rounded-lg bg-[#344054] px-4 py-2.5 text-sm font-semibold text-white no-underline transition hover:bg-[#A47C2D] hover:no-underline">
                        View all factories
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>
            @endif

            @if ($factories->hasPages())
                <div class="mt-8">
                    {{ $factories->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
