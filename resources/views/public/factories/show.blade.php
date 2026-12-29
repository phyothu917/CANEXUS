@extends('layouts.public')

@php
    $season = $factory->procurementSeasons->sortByDesc('starting_date')->first();
    $canePrice = $season
        ? $season->canePrices->sortByDesc('effective_from')->first()
        : null;
    $canePrice = $canePrice && $canePrice->effective_from?->toDateString() <= now()->toDateString()
        && (! $canePrice->effective_until || $canePrice->effective_until->toDateString() >= now()->toDateString())
        ? $canePrice
        : null;
    $procurementArea = $factory->procurementAreas->firstWhere('is_active', true);
    $regionName = $procurementArea?->region?->name ?? 'Myanmar';
    $township = $factory->address?->street?->ward?->township
        ?? $factory->address?->ward?->township
        ?? $factory->address?->township;
    $locationName = $township?->name
        ? $township->name . ' Township, ' . $regionName
        : $regionName;
    $shortLocation = $township?->name
        ? $township->name . ', ' . $regionName
        : $regionName;
    $totalCapacity = (float) ($season?->total_capacity_tons ?? 0);
    $acceptedCapacity = $season?->consumedCapacityTons() ?? 0;
    $seasonStatus = $season?->procurementStatus()
        ?? \App\Models\ProcurementSeason::STATUS_NOT_ANNOUNCED;
    $procurementOpen = $seasonStatus === \App\Models\ProcurementSeason::STATUS_OPEN;
    $status = match ($seasonStatus) {
        \App\Models\ProcurementSeason::STATUS_OPEN => 'Procurement Open',
        \App\Models\ProcurementSeason::STATUS_UPCOMING => 'Coming Soon',
        \App\Models\ProcurementSeason::STATUS_CLOSED => 'Season Closed',
        \App\Models\ProcurementSeason::STATUS_CAPACITY_REACHED => 'Capacity Reached',
        default => 'Not announced',
    };
    $seasonName = $season
        ? $season->starting_date->format('M Y') . ' - ' . $season->ending_date->format('M Y')
        : 'Not announced';
    $requirements = collect(preg_split('/\r\n|\r|\n/', $factory->supply_requirements ?? ''))
        ->map(fn($item) => trim($item))
        ->filter()
        ->values();
    $profileMedia = $factory->user?->profileImage();
@endphp

@section('title', $factory->name)

@section('content')
    @php
        $remainingCapacity = $season?->remainingCapacityTons() ?? 0;
        $consumedCapacity = $season?->consumedCapacityTons() ?? 0;
        $allocatedPercent = $totalCapacity > 0
            ? floor(min(100, ($consumedCapacity / $totalCapacity) * 100) * 100) / 100
            : 0;
    @endphp

    <section class="bg-[#F8F3E9]">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
            {{-- Breadcrumb --}}
            <nav aria-label="Breadcrumb" class="mb-5 text-xs font-medium text-[#7B7D78]">
                <a href="{{ route('home') }}" class="transition hover:text-[#A47C2D]">Home</a>
                <span class="mx-1.5 text-[#B9B3A6]">/</span>
                <a href="{{ route('factories.index') }}" class="transition hover:text-[#A47C2D]">Factories</a>
                <span class="mx-1.5 text-[#B9B3A6]">/</span>
                <span class="font-semibold text-[#344054]" aria-current="page">{{ $factory->name }}</span>
            </nav>

            {{-- Hero Section: Image Left + Details Right (no white card wrapper on right) --}}
            <div class="grid gap-8 lg:grid-cols-[0.92fr_1.08fr] lg:items-center">
                <div
                    class="group relative min-h-[260px] overflow-hidden rounded-lg border border-[#E8E0D1] bg-[#E5E0D6] shadow-sm sm:min-h-[310px]">
                    <img src="{{ $profileMedia
                        ? route('factories.profile-image', ['factory' => $factory])
                        : asset('images/canexus-hero.jpg') }}"
                        alt="{{ $factory->name }} operations"
                        class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-[1.02]">
                </div>

                <div class="flex flex-col justify-center">
                    <h1 class="text-3xl font-bold tracking-tight text-[#263040] sm:text-4xl">
                        {{ $factory->name }}
                    </h1>

                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#7B7D78]">
                            <span class="h-2 w-2 rounded-full bg-[#C49A45]"></span>
                            {{ $shortLocation }}
                        </span>
                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold',
                            'bg-[#E4F5EC] text-[#177A4A]' => $procurementOpen,
                            'bg-amber-100 text-amber-800' => !$procurementOpen,
                        ])>
                            <span @class([
                                'h-1.5 w-1.5 rounded-full',
                                'bg-[#177A4A]' => $procurementOpen,
                                'bg-amber-600' => !$procurementOpen,
                            ])></span>
                            {{ $procurementOpen ? 'Open for Procurement' : $status }}
                        </span>
                    </div>

                    <p class="mt-4 max-w-xl text-sm leading-6 text-[#68717D]">
                        {{ $factory->description ?: 'Registered sugarcane procurement factory.' }}
                    </p>

                    <div class="mt-6 flex flex-wrap items-center gap-8 border-t border-[#E5DEC9] pt-5">
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $factory->contact_phone ?: '') }}"
                            class="inline-flex items-center gap-2 text-xs font-bold text-[#344054] transition hover:text-[#A47C2D]">
                            <x-icon name="phone" class="h-3.5 w-3.5 shrink-0 text-[#B84A39]" />
                            {{ $factory->contact_phone ?: 'Not announced' }}
                        </a>
                        <a href="mailto:{{ $factory->contact_email }}"
                            class="inline-flex min-w-0 items-center gap-2 text-xs font-bold text-[#344054] transition hover:text-[#A47C2D]">
                            <x-icon name="mail" class="h-3.5 w-3.5 shrink-0 text-[#68717D]" />
                            <span class="truncate">{{ $factory->contact_email ?: 'Not announced' }}</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- 4 KPI Stat Cards --}}
            <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article class="rounded-lg border border-[#E8E0D1] bg-white px-5 py-4 shadow-sm">
                    <p class="text-[11px] font-medium text-[#81847F]">Cane Purchasing Price</p>
                    @if ($canePrice)
                        <p class="mt-1.5 text-lg font-bold tracking-tight text-[#263040]">
                            {{ number_format((int) ($canePrice?->price_per_ton ?? 0)) }} MMK / ton
                        </p>
                        <p class="mt-0.5 text-[10px] text-[#9A958A]">(Illustrative)</p>
                    @else
                        <p class="mt-1.5 text-base font-bold text-[#263040]">Not announced</p>
                        <p class="mt-0.5 text-[10px] text-[#9A958A]">Check back for updates</p>
                    @endif
                </article>

                <article class="rounded-lg border border-[#E8E0D1] bg-white px-5 py-4 shadow-sm">
                    <p class="text-[11px] font-medium text-[#81847F]">Remaining Capacity</p>
                    <p class="mt-1.5 text-lg font-bold tracking-tight text-[#263040]">
                        {{ number_format($remainingCapacity, 2) }} tons
                    </p>
                    <p class="mt-0.5 text-[10px] text-[#9A958A]">of {{ number_format($totalCapacity, 2) }} tons</p>
                </article>

                <article class="rounded-lg border border-[#E8E0D1] bg-white px-5 py-4 shadow-sm">
                    <p class="text-[11px] font-medium text-[#81847F]">Procurement Season</p>
                    <p class="mt-1.5 text-lg font-bold tracking-tight text-[#263040]">
                        {{ $seasonName }}
                    </p>
                </article>

                <article class="rounded-lg border border-[#E8E0D1] bg-white px-5 py-4 shadow-sm">
                    <p class="text-[11px] font-medium text-[#81847F]">Procurement Area</p>
                    <p class="mt-1.5 text-lg font-bold tracking-tight text-[#263040]">
                        {{ $regionName }}
                    </p>
                </article>
            </div>

            {{-- Capacity Overview & Supply Requirements --}}
            <div class="mt-5 grid gap-5 lg:grid-cols-2">
                <section class="flex flex-col justify-between rounded-lg border border-[#E8E0D1] bg-white p-6 shadow-sm"
                    aria-labelledby="capacity-heading">
                    <div>
                        <div class="flex items-center justify-between gap-4">
                            <h2 id="capacity-heading" class="text-base font-bold text-[#263040]">Capacity Overview</h2>
                            <span class="text-xs font-bold text-[#B18B3E]">
                                {{ number_format($allocatedPercent, 2) }}% allocated
                            </span>
                        </div>

                        <div class="mt-5 h-3 overflow-hidden rounded-full bg-[#E5E7EB]">
                            <div class="h-full rounded-full bg-[#C49A45]"
                                style="width: {{ min(100, $allocatedPercent) }}%"></div>
                        </div>

                        <div class="mt-3 flex items-center justify-between text-xs">
                            <span class="font-bold text-[#B18B3E]">{{ number_format($acceptedCapacity, 2) }} tons
                                accepted capacity</span>
                            <span class="text-[#81847F]">{{ number_format($totalCapacity, 2) }} tons total</span>
                        </div>
                    </div>

                    <p class="mt-6 text-[11px] text-[#9A958A]">
                        Progress tracking is updated daily during harvesting season.
                    </p>
                </section>

                <section class="rounded-lg border border-[#E8E0D1] bg-white p-6 shadow-sm"
                    aria-labelledby="requirements-heading">
                    <h2 id="requirements-heading" class="text-base font-bold text-[#263040]">
                        Supply Requirements
                    </h2>
                    <ul class="mt-4 space-y-2.5">
                        @foreach ($requirements->isNotEmpty() ? $requirements : collect([
                            'Supply requests are subject to the announced procurement season.',
                            'Delivery must follow factory procurement rules.',
                            'Supply requests are subject to remaining factory capacity.',
                        ]) as $requirement)
                            <li class="flex items-start gap-2.5 text-xs leading-5 text-[#596273]">
                                <x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#B18B3E]" />
                                <span>{{ $requirement }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>

            {{-- Factory account-defined transportation and labor rates --}}
            <section class="mt-5 rounded-lg border border-[#E8E0D1] bg-white p-6 shadow-sm"
                aria-labelledby="cost-rules-heading">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="cost-rules-heading" class="text-base font-bold text-[#263040]">Cost Rules</h2>
                        <p class="mt-1 text-xs leading-5 text-[#81847F]">
                            Transportation and labor rates are set in the factory account's Cost Management module.
                        </p>
                    </div>
                    <span class="rounded-full bg-[#F8F3E9] px-3 py-1 text-[10px] font-semibold text-[#8B6B2B]">
                        Factory managed
                    </span>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <article class="rounded-md border border-[#EEE9DF] bg-[#FCFAF5] p-4">
                        <div class="flex items-start gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#EFDEBB] text-[#8B6B2B]">
                                <x-icon name="truck" class="h-4 w-4" />
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-[#344054]">Transportation Fees</h3>
                                <ul class="mt-2 space-y-1 text-xs leading-5 text-[#68717D]">
                                    <li>Distance rate: per mile</li>
                                    <li>Quantity rate: per ton</li>
                                </ul>
                                <p class="mt-2 text-[10px] font-medium text-[#9A958A]">
                                    Rates will appear here once configured by the factory.
                                </p>
                            </div>
                        </div>
                    </article>

                    <article class="rounded-md border border-[#EEE9DF] bg-[#FCFAF5] p-4">
                        <div class="flex items-start gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#EFDEBB] text-[#8B6B2B]">
                                <x-icon name="users" class="h-4 w-4" />
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-[#344054]">Labor Costs</h3>
                                <p class="mt-2 text-xs leading-5 text-[#68717D]">Labor rate: per ton</p>
                                <p class="mt-2 text-[10px] font-medium text-[#9A958A]">
                                    Rate will appear here once configured by the factory.
                                </p>
                            </div>
                        </div>
                    </article>
                </div>
            </section>

            {{-- Factory Location & Ready to Supply CTA --}}
            <div class="mt-5 grid gap-5 lg:grid-cols-2">
                <section class="rounded-lg border border-[#E8E0D1] bg-white p-6 shadow-sm"
                    aria-labelledby="location-heading">
                    <h2 id="location-heading" class="text-base font-bold text-[#263040]">Factory Location</h2>
                    <div class="mt-4 grid gap-5 sm:grid-cols-[1.15fr_1fr] sm:items-center">
                        <div class="relative flex h-36 items-center justify-center overflow-hidden rounded-md bg-[#EAE4D7]"
                            aria-label="Illustrative map">
                            <div class="absolute h-[150%] w-4 rotate-[-22deg] bg-white/85"></div>
                            <div class="absolute h-4 w-[150%] rotate-[18deg] bg-white/85"></div>
                            <div class="absolute h-[150%] w-2 rotate-[38deg] bg-[#D9CFB8]/70"></div>
                            <span
                                class="relative -mt-4 flex h-4 w-4 rounded-full bg-[#C49A45] ring-4 ring-white shadow"></span>
                            <span
                                class="absolute bottom-3 rounded bg-[#344054] px-2.5 py-1 text-[10px] font-semibold text-white shadow-sm">
                                {{ $factory->name }}
                            </span>
                        </div>

                        <div class="flex flex-col justify-center gap-3 text-xs text-[#596273]">
                            <p class="flex items-start gap-2 font-medium leading-5 text-[#344054]">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-[#344054]"></span>
                                <span>{{ $locationName }}</span>
                            </p>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $factory->contact_phone ?: '') }}"
                                class="flex items-center gap-2 font-bold text-[#344054] transition hover:text-[#A47C2D]">
                                <x-icon name="phone" class="h-3.5 w-3.5 shrink-0 text-[#B84A39]" />
                                {{ $factory->contact_phone ?: 'Not announced' }}
                            </a>
                            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($locationName) }}"
                                target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 font-semibold text-[#C49A45] underline decoration-[#C49A45]/60 underline-offset-4 transition hover:text-[#8B6B2B]">
                                View on Google Maps
                            </a>
                        </div>
                    </div>
                </section>

                <section
                    class="relative isolate flex flex-col justify-center overflow-hidden rounded-lg bg-[#263040] p-6 text-white shadow-sm sm:p-8"
                    aria-labelledby="supply-cta-heading">
                    {{-- Decorative Sugarcane Stalks Silhouette --}}
                    <svg class="pointer-events-none absolute -bottom-4 right-4 -z-10 h-56 w-44 text-[#4C6438]/65"
                        viewBox="0 0 160 220" fill="none" stroke="currentColor" stroke-width="5"
                        stroke-linecap="round">
                        <path d="M95 215 C92 150, 96 80, 102 10" />
                        <path d="M125 215 C122 155, 126 95, 132 25" />
                        <path d="M96 145 C75 130, 50 135, 35 150" />
                        <path d="M98 100 C70 85, 42 90, 22 108" />
                        <path d="M100 58 C78 42, 55 46, 38 62" />
                        <path d="M126 125 C142 110, 152 112, 160 120" />
                        <path d="M129 78 C144 64, 154 66, 162 74" />
                    </svg>

                    <h2 id="supply-cta-heading" class="text-xl font-bold tracking-tight sm:text-2xl">
                        Ready to Supply Your Sugarcane?
                    </h2>
                    <p class="mt-2 max-w-sm text-xs leading-5 text-white/75">
                        Submit a supply request to this factory and track its progress through Canexus.
                    </p>
                    <div>
                        @if ($procurementOpen)
                            @auth
                                <a href="{{ route('supply-requests.create', ['factory' => $factory->id]) }}"
                                    class="mt-5 inline-flex items-center gap-2 rounded bg-[#D4AF53] px-4 py-2 text-xs font-bold text-[#263040] transition hover:bg-[#E2C16B]">
                                    <span>&#9658;</span>
                                    Submit Supply Request
                                </a>
                            @else
                                <a href="{{ route('login') }}"
                                    class="mt-5 inline-flex items-center gap-2 rounded bg-[#D4AF53] px-4 py-2 text-xs font-bold text-[#263040] transition hover:bg-[#E2C16B]">
                                    <span>&#9658;</span>
                                    Login to Submit a Supply Request
                                </a>
                            @endauth
                        @else
                            <span
                                class="mt-5 inline-flex rounded bg-gray-300 px-4 py-2 text-xs font-semibold text-gray-600">
                                {{ $status === 'Capacity Reached' ? 'Season Capacity Reached' : $status }}
                            </span>
                        @endif
                    </div>
                    @if ($procurementOpen)
                        <p class="mt-4 text-[11px] text-white/50">Login required to submit a request</p>
                    @endif
                </section>
            </div>
        </div>
    </section>
@endsection
