@extends('layouts.public')

@section('title', 'Home')

@section('content')

    {{-- ============================================================
     1. HERO SECTION
============================================================ --}}

    <section class="relative isolate min-h-[620px] overflow-hidden bg-[#263B2B]">

        {{-- Background Image --}}

        <div class="absolute inset-0 -z-20">
            <img src="{{ asset('images/canexus-hero.jpg') }}" alt="Sugarcane plantation and sugar factory"
                class="h-full w-full object-cover">
        </div>

        {{-- Image Overlay --}}

        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-[#17291D]/85 via-[#17291D]/45 to-[#17291D]/10"></div>


        {{-- Hero Container --}}

        <div
            class="relative mx-auto grid min-h-[620px] items-center gap-8 px-4 py-16 sm:px-6 lg:grid-cols-[1.3fr_0.7fr] lg:px-8 lg:py-12"
            style="max-width: 1436px;">

            {{-- Hero Content --}}

            <div class="relative z-10 max-w-2xl text-white">

                <span
                    class="inline-flex items-center gap-2 rounded-full border border-white/30 bg-white/10 px-4 py-2 text-xs font-semibold tracking-wide text-[#F5E5B3] backdrop-blur">

                    <span class="h-2 w-2 rounded-full bg-[#D6B94F]"></span>

                    INTEGRATED SUGARCANE PROCUREMENT PLATFORM

                </span>


                <h1 class="mt-7 text-4xl font-bold leading-tight tracking-tight sm:text-5xl lg:text-6xl">

                    Connecting Sugarcane Farmers and Factories.

                </h1>


                <p class="mt-6 max-w-xl text-base leading-7 text-white/85 sm:text-lg">

                    A smarter way to connect sugarcane farmers, sugar factories,
                    and transport teams through one integrated platform.

                </p>


                <div class="mt-9 flex flex-wrap gap-4">

                    <a href="{{ route('factories.index') }}"
                        class="inline-flex items-center gap-2 rounded-full bg-[#D6B94F] px-6 py-3 text-sm font-bold text-[#263323] shadow-md transition hover:-translate-y-0.5 hover:bg-[#E5CE70]">

                        Explore Factories

                        <x-icon name="arrow-right" class="h-4 w-4" />

                    </a>


                    <a href="{{ route('about') }}"
                        class="inline-flex items-center gap-2 rounded-full border border-white/60 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/10">

                        Explore Canexus

                    </a>

                </div>

            </div>


            {{-- Our Mission Card --}}

            <div class="relative z-10 flex h-full items-end justify-end lg:pb-10 lg:pr-4">

                <div
                    class="w-full max-w-[350px] rounded-xl border border-white/20 bg-[#263323]/65 p-5 text-white shadow-xl backdrop-blur-md">

                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#E5CE70]">
                        OUR MISSION
                    </p>


                    <h2 class="mt-3 text-lg font-bold leading-snug">
                        Empowering a Connected Sugarcane Community
                    </h2>


                    <p class="mt-3 text-sm leading-6 text-white/80">

                        Our mission is to connect sugarcane farmers, factories,
                        and transport teams through an integrated platform
                        that makes procurement more organized, transparent,
                        and efficient.

                    </p>

                </div>

            </div>

        </div>

    </section>




    {{-- ============================================================
     2. PARTICIPATING FACTORIES
============================================================ --}}

    <section id="factories" class="scroll-mt-24 bg-[#F8F3E9]">

        <div class="mx-auto px-4 py-16 sm:px-6 lg:px-8" style="max-width: 1436px;">


            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">

                <div>

                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18B3E]">
                        FACTORY NETWORK
                    </p>

                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-[#344054] sm:text-3xl">
                        Explore Participating Factories
                    </h2>

                    <p class="mt-3 text-sm leading-6 text-[#7B7D78]">
                        Discover sugar factories and explore their procurement information.
                    </p>

                </div>


                <a href="{{ route('factories.index') }}"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-[#A47C2D] hover:underline">

                    View All Factories

                    <x-icon name="arrow-right" class="h-4 w-4" />

                </a>

            </div>


            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach (\App\Models\Factory::query()->where('is_active', true)->with('user.media')->latest()->limit(4)->get() as $factory)
                    @php
                        $season = $factory->procurementSeasons()->latest('starting_date')->first();
                        $canePrice = $season ? $season->canePrices()->latest('effective_from')->first() : null;
                        $canePrice =
                            $canePrice &&
                            $canePrice->effective_from?->toDateString() <= now()->toDateString() &&
                            (!$canePrice->effective_until ||
                                $canePrice->effective_until->toDateString() >= now()->toDateString())
                                ? $canePrice
                                : null;
                        $procurementArea = $factory
                            ->procurementAreas()
                            ->where('is_active', true)
                            ->with('region')
                            ->first();
                        $procurementOpen =
                            $season &&
                            $season->starting_date?->lessThanOrEqualTo(now()) &&
                            $season->ending_date?->greaterThanOrEqualTo(now());
                        $status = $procurementOpen ? 'Procurement Open' : 'Coming Soon';
                        $regionName = $procurementArea?->region?->name ?? 'Myanmar';
                        $factorySlug = \Illuminate\Support\Str::slug($factory->name);
                        $profileMedia = $factory->user?->profileImage();
                    @endphp

                    <article
                        class="group flex h-full flex-col overflow-hidden rounded-2xl border border-[#E8E0D1] bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-[#344054]/10">
                        <a href="{{ route('factories.show', $factorySlug) }}"
                            class="relative block h-52 overflow-hidden bg-[#E5E0D6] no-underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-[-3px] focus-visible:outline-[#C49A45]"
                            aria-label="View {{ $factory->name }} details">
                            <img src="{{ $profileMedia ? route('factories.profile-image', ['factory' => $factory]) : asset('images/canexus-hero.jpg') }}"
                                alt="{{ $factory->name }}"
                                class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            <div
                                class="absolute inset-0 bg-gradient-to-t from-[#1E293B]/65 via-transparent to-[#1E293B]/10">
                            </div>
                            <span
                                class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-full border border-white/50 bg-white/95 px-3 py-1.5 text-xs font-semibold text-[#344054]">
                                <span @class([
                                    'h-1.5 w-1.5 rounded-full',
                                    'bg-emerald-500' => $procurementOpen,
                                    'bg-amber-500' => !$procurementOpen,
                                ])></span>
                                {{ $status }}
                            </span>
                            <span
                                class="absolute bottom-4 left-4 inline-flex items-center gap-2 text-sm font-semibold text-white">
                                <x-icon name="factory" class="h-4 w-4" />
                                Canexus Factory Network
                            </span>
                        </a>

                        <div class="flex flex-1 flex-col p-5 sm:p-6">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#A47C2D]">
                                    {{ $regionName }}
                                </p>
                                <h3
                                    class="mt-2 text-lg font-bold leading-snug text-[#344054] transition group-hover:text-[#A47C2D]">
                                    {{ $factory->name }}
                                </h3>
                                <p class="mt-2 flex items-start gap-2 text-sm leading-5 text-[#81847F]">
                                    <x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-[#A47C2D]" />
                                    {{ $regionName }}
                                </p>
                            </div>

                            <div class="mt-5 grid grid-cols-2 gap-3 border-t border-[#EEE9DF] pt-4">
                                <div>
                                    <p class="text-[11px] font-medium text-[#9A958A]">Cane price</p>
                                    <p class="mt-1 text-sm font-bold text-[#344054]">
                                        @if ($canePrice)
                                            {{ number_format((int) ($canePrice?->price_per_ton ?? 0)) }}
                                            <span class="text-[10px] font-medium text-[#81847F]">MMK / ton</span>
                                        @else
                                            Not announced
                                        @endif
                                    </p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium text-[#9A958A]">Annual capacity</p>
                                    <p class="mt-1 text-sm font-bold text-[#344054]">
                                        {{ number_format((float) ($season?->total_capacity_tons ?? 0), 2) }}
                                        <span class="text-[10px] font-medium text-[#81847F]">tons</span>
                                    </p>
                                </div>
                            </div>

                            <a href="{{ route('factories.show', $factorySlug) }}"
                                class="mt-5 inline-flex items-center justify-between rounded-lg border border-[#E8E0D1] px-4 py-2.5 text-sm font-semibold text-[#8B6B2B] no-underline transition hover:border-[#C49A45] hover:bg-[#FCFAF5] hover:text-[#795B27]">
                                <span>Explore factory profile</span>
                                <x-icon name="arrow-right" class="h-4 w-4 transition group-hover:translate-x-0.5" />
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

        </div>

    </section>



    {{-- ============================================================
     3. MARKET PRICES
============================================================ --}}

    <section id="market-price" class="scroll-mt-24 bg-[#F0EADB]">

        <div class="mx-auto px-4 py-16 sm:px-6 lg:px-8" style="max-width: 1436px;">


            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">

                <div>

                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18B3E]">
                        {{ __('MARKET INFORMATION') }}
                    </p>

                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-[#344054] sm:text-3xl">
                        {{ __('Latest Sugar Market Prices') }}
                    </h2>

                    <p class="mt-3 text-sm text-[#7B7D78]">
                        {{ __('Stay informed about published sugar market information.') }}
                    </p>

                </div>


                <a href="{{ route('market-prices.index') }}"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-[#A47C2D] hover:underline">

                    {{ __('View Market Prices') }}

                    <x-icon name="arrow-right" class="h-4 w-4" />

                </a>

            </div>


            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">

                @forelse ($sugarMarketPrices as $market)
                    <article
                        class="rounded-xl border border-[#E6DDCE] border-t-4 border-t-[#C49A45] bg-white p-6 shadow-sm transition hover:shadow-md">

                        <div class="flex items-center justify-between">

                            <h3 class="text-sm font-semibold text-[#344054]">
                                {{ __($market->market_label) }}
                            </h3>

                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#F5EBD3] text-[#A47C2D]">
                                <x-icon name="trending-up" class="h-5 w-5" />
                            </span>

                        </div>

                        <p class="mt-3 text-sm font-medium text-[#68717D]">
                            {{ __($market->product_name) }}
                        </p>

                        <div class="mt-6">

                            <p class="text-xs font-medium text-[#81847F]">
                                {{ __('Current week') }}
                            </p>

                            <p class="mt-1 text-2xl font-bold tracking-tight text-[#344054]">
                                {{ $market->current_week_price }}
                            </p>

                            <p class="mt-1 text-sm text-[#81847F]">
                                {{ __($market->unit_label) }}
                            </p>

                        </div>

                        <div class="mt-5 border-t border-[#EEE9DF] pt-4">
                            <p class="text-xs text-[#81847F]">
                                {{ __('Previous week:') }}
                                <span class="font-semibold text-[#344054]">
                                    {{ $market->previous_week_price }} {{ __($market->unit_label) }}
                                </span>
                            </p>
                            <p class="mt-2 text-xs text-[#96958F]">
                                {{ __('Report date:') }} {{ $market->report_date?->format('Y-m-d') }}
                            </p>
                        </div>

                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-[#DED3BF] bg-white px-6 py-10 text-center text-sm text-[#81847F] sm:col-span-2 lg:col-span-3 xl:col-span-4">
                        {{ __('No sugar market prices are available yet.') }}
                    </p>
                @endforelse

            </div>

        </div>

    </section>



    {{-- ============================================================
     4. KNOWLEDGE AND FARMING GUIDES
============================================================ --}}

    <section id="knowledge" class="scroll-mt-24 bg-[#F8F3E9]">

        <div class="mx-auto px-4 py-16 sm:px-6 lg:px-8" style="max-width: 1436px;">


            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">

                <div>

                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18B3E]">
                        KNOWLEDGE CENTER
                    </p>

                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-[#344054] sm:text-3xl">
                        Farming and Procurement Guides
                    </h2>

                    <p class="mt-3 text-sm text-[#7B7D78]">
                        Learn useful practices and information for sugarcane farming and procurement.
                    </p>

                </div>


                <a href="{{ route('knowledge.index') }}" class="text-sm font-semibold text-[#A47C2D] hover:underline">
                    View all articles →
                </a>

            </div>


            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">

                @forelse ($knowledgePosts as $post)
                    <article
                        class="group flex flex-col overflow-hidden rounded-xl border border-[#E8E0D1] bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
                        style="height: 24rem;">

                        @if ($post->media->isNotEmpty())
                            <img src="{{ route('knowledge.image', ['id' => $post->id]) }}" alt="{{ $post->title }}"
                                class="h-48 w-full shrink-0 object-cover" style="height: 10rem;">
                        @else
                            <div class="flex h-48 shrink-0 items-center justify-center bg-[#E9E2D5]"
                                style="height: 10rem;">
                                <x-icon name="book-open" class="h-12 w-12 text-[#A47C2D]" />
                            </div>
                        @endif


                        <div class="flex min-h-0 flex-1 flex-col p-4">

                            <span
                                class="max-w-[9rem] truncate whitespace-nowrap rounded-md bg-[#F5EBD3] px-3 py-1 text-xs font-semibold text-[#98732D]">
                                {{ $post->tags->first()?->name ?? 'Knowledge Guide' }}
                            </span>


                            <h3 class="mt-3 min-h-[3rem] line-clamp-2 font-bold text-[#344054] group-hover:text-[#A47C2D]">
                                {{ $post->title }}
                            </h3>


                            <p class="mt-2 line-clamp-2 text-sm leading-6 text-[#81847F]">
                                {{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->content), 150) }}
                            </p>


                            <a href="{{ route('knowledge.show', ['slug' => $post->canonicalSlug()]) }}"
                                class="mt-auto inline-flex items-center gap-2 pt-3 text-sm font-semibold text-[#A47C2D]">

                                See more

                                <x-icon name="arrow-right" class="h-4 w-4" />

                            </a>

                        </div>

                    </article>
                @empty
                    <p
                        class="rounded-xl border border-[#E8E0D1] bg-white px-6 py-10 text-center text-sm text-[#81847F] sm:col-span-2 lg:col-span-3 xl:col-span-4">
                        Knowledge articles will appear here when they are published.
                    </p>
                @endforelse

            </div>

        </div>

    </section>



    {{-- ============================================================
     5. COMMUNITY
============================================================ --}}

    <section class="bg-[#F0EADB]">

        <div class="mx-auto px-4 py-16 sm:px-6 lg:px-8" style="max-width: 1436px;">


            <div class="mb-8">

                <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18B3E]">
                    OUR COMMUNITY
                </p>

                <h2 class="mt-2 text-2xl font-bold tracking-tight text-[#344054] sm:text-3xl">
                    Bringing the Sugarcane Community Together
                </h2>

                <p class="mt-3 text-sm text-[#7B7D78]">
                    A connected platform for everyone involved in the sugarcane supply chain.
                </p>

            </div>


            <div class="grid gap-6 md:grid-cols-3">

                @foreach ([['icon' => 'wheat', 'title' => 'Sugarcane Farmers', 'description' => 'Explore factories, submit supply requests, and follow deliveries and payments.'], ['icon' => 'factory', 'title' => 'Sugar Factories', 'description' => 'Manage procurement operations, factory capacity, staff, and payments.'], ['icon' => 'truck', 'title' => 'Transport Teams', 'description' => 'Coordinate transport teams, drivers, vehicles, and delivery trips.']] as $community)
                    <article class="rounded-xl border border-[#E6DDCE] bg-white p-6 shadow-sm">

                        <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#F5EBD3] text-[#A47C2D]">

                            <x-icon name="{{ $community['icon'] }}" class="h-6 w-6" />

                        </span>


                        <h3 class="mt-5 font-bold text-[#344054]">
                            {{ $community['title'] }}
                        </h3>


                        <p class="mt-3 text-sm leading-6 text-[#81847F]">
                            {{ $community['description'] }}
                        </p>

                    </article>
                @endforeach

            </div>

        </div>

    </section>



    {{-- ============================================================
     6. FARMER FEATURES
============================================================ --}}

    <section class="bg-[#F8F3E9]">

        <div class="mx-auto px-4 py-16 sm:px-6 lg:px-8" style="max-width: 1436px;">


            <div class="mb-8">

                <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18B3E]">
                    FARMER BENEFITS
                </p>

                <h2 class="mt-2 text-2xl font-bold tracking-tight text-[#344054] sm:text-3xl">
                    From Farm to Factory
                </h2>

                <p class="mt-3 text-sm text-[#7B7D78]">
                    Useful tools to help farmers manage their sugarcane supply activities.
                </p>

            </div>


            <div class="grid gap-5 sm:grid-cols-2">

                @foreach ([['icon' => 'clipboard-list', 'title' => 'Request Tracking', 'description' => 'Follow the progress of submitted sugarcane supply requests.'], ['icon' => 'wallet', 'title' => 'Payment Overview', 'description' => 'Review delivered tonnage, deductions, and payment records.'], ['icon' => 'truck', 'title' => 'Delivery Information', 'description' => 'Keep track of assigned trips and delivery information.'], ['icon' => 'bell', 'title' => 'Notifications', 'description' => 'Receive updates about requests, transportation, and payments.']] as $feature)
                    <article
                        class="flex gap-5 rounded-xl border border-[#E8E0D1] bg-white p-6 shadow-sm transition hover:shadow-md">

                        <span
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#F5EBD3] text-[#A47C2D]">

                            <x-icon name="{{ $feature['icon'] }}" class="h-6 w-6" />

                        </span>


                        <div>

                            <h3 class="font-bold text-[#344054]">
                                {{ $feature['title'] }}
                            </h3>


                            <p class="mt-2 text-sm leading-6 text-[#81847F]">
                                {{ $feature['description'] }}
                            </p>

                        </div>

                    </article>
                @endforeach

            </div>

        </div>

    </section>



    {{-- ============================================================
     7. PROCUREMENT PROCESS
============================================================ --}}

    <section class="bg-[#F0EADB]">

        <div class="mx-auto px-4 py-16 sm:px-6 lg:px-8" style="max-width: 1436px;">


            <div class="mb-8">

                <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18B3E]">
                    HOW IT WORKS
                </p>

                <h2 class="mt-2 text-2xl font-bold tracking-tight text-[#344054] sm:text-3xl">
                    A More Connected Procurement Process
                </h2>

                <p class="mt-3 text-sm text-[#7B7D78]">
                    Follow an organized process from supply request to final payment.
                </p>

            </div>


            <div class="grid gap-5 sm:grid-cols-2">

                @foreach ([['number' => '01', 'title' => 'Factory Discovery', 'description' => 'Farmers explore participating factories and procurement information.'], ['number' => '02', 'title' => 'Supply Request', 'description' => 'Farmers submit sugarcane supply requests to their selected factory.'], ['number' => '03', 'title' => 'Delivery Coordination', 'description' => 'Factories arrange transport teams, vehicles, and delivery trips.'], ['number' => '04', 'title' => 'Weighing and Payment', 'description' => 'Delivered sugarcane is weighed and payment records are managed.']] as $step)
                    <article class="flex gap-5 rounded-xl border border-[#E6DDCE] bg-white p-6 shadow-sm">

                        <span
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#C49A45] text-sm font-bold text-white shadow-sm">

                            {{ $step['number'] }}

                        </span>


                        <div>

                            <h3 class="font-bold text-[#344054]">
                                {{ $step['title'] }}
                            </h3>


                            <p class="mt-2 text-sm leading-6 text-[#81847F]">
                                {{ $step['description'] }}
                            </p>

                        </div>

                    </article>
                @endforeach

            </div>

        </div>

    </section>



    {{-- ============================================================
     8. ABOUT AND CONTACT
============================================================ --}}

    <section id="about" class="scroll-mt-24 bg-[#F8F3E9]">

            <div class="mx-auto px-4 py-16 sm:px-6 lg:px-8" style="max-width: 1436px;">

            <div class="space-y-16">

                {{-- ABOUT CANEXUS --}}

                <div class="grid items-center gap-10 lg:grid-cols-2">

                    <div>

                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18B3E]">
                            ABOUT CANEXUS
                        </p>

                        <h2 class="mt-2 text-2xl font-bold tracking-tight text-[#344054] sm:text-3xl">
                            Connecting the Sugarcane Supply Chain
                        </h2>

                        <p class="mt-5 text-sm leading-7 text-[#737B84]">
                            Canexus is an integrated sugarcane procurement and supply chain
                            management platform designed to connect sugarcane farmers,
                            sugar factories, and transport teams.
                        </p>

                        <p class="mt-4 text-sm leading-7 text-[#737B84]">
                            The platform aims to make procurement activities more organized
                            by bringing supply requests, transportation, delivery records,
                            and payment information into one place.
                        </p>

                        <div class="mt-7 space-y-4">
                            @foreach ([['icon' => 'clipboard-check', 'title' => 'Organized Procurement', 'description' => 'Connect farmers with participating factories.'], ['icon' => 'chart-no-axes-combined', 'title' => 'Transparent Information', 'description' => 'Make procurement and delivery information easier to follow.'], ['icon' => 'users', 'title' => 'Connected Community', 'description' => 'Bring farmers, factories, and transport teams together.']] as $benefit)
                                <div class="flex gap-4 rounded-xl border border-[#E8E0D1] bg-white p-4">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#F5EBD3] text-[#A47C2D]">
                                        <x-icon name="{{ $benefit['icon'] }}" class="h-5 w-5" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-[#344054]">
                                            {{ $benefit['title'] }}
                                        </h3>
                                        <p class="mt-1 text-sm text-[#81847F]">
                                            {{ $benefit['description'] }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                    </div>

                    <figure class="overflow-hidden rounded-2xl border border-[#E8E0D1] bg-white shadow-sm">
                        <img src="{{ asset('images/canexus-company.jpeg') }}"
                            alt="CANEXUS company office building"
                            class="h-full min-h-[22rem] w-full object-cover" loading="lazy">
                    </figure>

                </div>

                {{-- CONTACT DETAILS AND FORM --}}

                <div id="contact" class="scroll-mt-24">

                    <div class="grid items-start gap-8 lg:grid-cols-2">

                        <div>

                            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18B3E]">
                                GET IN TOUCH
                            </p>

                            <h2 class="mt-2 text-2xl font-bold tracking-tight text-[#344054] sm:text-3xl">
                                Contact Canexus
                            </h2>

                            <p class="mt-3 text-sm leading-6 text-[#81847F]">
                                Have a question or want to learn more about Canexus?
                                We'd be happy to hear from you.
                            </p>

                            <p class="mt-2 text-xs leading-5 text-[#81847F]">
                                Sample contact details - replace these with official CANEXUS information.
                            </p>

                            <div class="mt-6 space-y-3">
                                <div class="flex gap-4 rounded-xl border border-[#E8E0D1] bg-white p-4">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#F5EBD3] text-[#A47C2D]">
                                        <x-icon name="map-pin" class="h-5 w-5" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-[#344054]">Our Address</h3>
                                        <p class="mt-1 text-sm leading-6 text-[#81847F]">
                                            CANEXUS Sample Office, Yangon, Myanmar
                                        </p>
                                    </div>
                                </div>

                                <div class="flex gap-4 rounded-xl border border-[#E8E0D1] bg-white p-4">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#F5EBD3] text-[#A47C2D]">
                                        <x-icon name="phone" class="h-5 w-5" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-[#344054]">Phone</h3>
                                        <p class="mt-1 text-sm text-[#81847F]">+95 9 981 692 696</p>
                                    </div>
                                </div>

                                <div class="flex gap-4 rounded-xl border border-[#E8E0D1] bg-white p-4">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#F5EBD3] text-[#A47C2D]">
                                        <x-icon name="mail" class="h-5 w-5" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-[#344054]">Email</h3>
                                        <p class="mt-1 text-sm text-[#81847F]">phyo223@canexus.com</p>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="rounded-xl border border-[#E8E0D1] bg-white p-6 shadow-sm">

                            {{-- Visual placeholder: connect to a real POST route later --}}

                            <form action="#" method="POST" class="space-y-5">

                                <div class="grid gap-4 sm:grid-cols-2">

                                    <div>

                                        <label for="contact-name" class="mb-2 block text-sm font-semibold text-[#344054]">
                                            Your Name
                                        </label>

                                        <input id="contact-name" type="text" name="name" placeholder="Enter your name"
                                            class="w-full rounded-lg border border-[#DED3BF] bg-[#FFFEFC] px-4 py-3 text-sm text-[#344054] outline-none transition placeholder:text-[#A4A49E] focus:border-[#C49A45] focus:ring-1 focus:ring-[#C49A45]">

                                    </div>

                                    <div>

                                        <label for="contact-email" class="mb-2 block text-sm font-semibold text-[#344054]">
                                            Email Address
                                        </label>

                                        <input id="contact-email" type="email" name="email"
                                            placeholder="Enter your email"
                                            class="w-full rounded-lg border border-[#DED3BF] bg-[#FFFEFC] px-4 py-3 text-sm text-[#344054] outline-none transition placeholder:text-[#A4A49E] focus:border-[#C49A45] focus:ring-1 focus:ring-[#C49A45]">

                                    </div>

                                </div>

                                <div>

                                    <label for="contact-subject" class="mb-2 block text-sm font-semibold text-[#344054]">
                                        Subject
                                    </label>

                                    <input id="contact-subject" type="text" name="subject" placeholder="Enter subject"
                                        class="w-full rounded-lg border border-[#DED3BF] bg-[#FFFEFC] px-4 py-3 text-sm text-[#344054] outline-none transition placeholder:text-[#A4A49E] focus:border-[#C49A45] focus:ring-1 focus:ring-[#C49A45]">

                                </div>

                                <div>

                                    <label for="contact-message" class="mb-2 block text-sm font-semibold text-[#344054]">
                                        Message
                                    </label>

                                    <textarea id="contact-message" name="message" rows="4" placeholder="Write your message..."
                                        class="w-full resize-none rounded-lg border border-[#DED3BF] bg-[#FFFEFC] px-4 py-3 text-sm text-[#344054] outline-none transition placeholder:text-[#A4A49E] focus:border-[#C49A45] focus:ring-1 focus:ring-[#C49A45]"></textarea>

                                </div>

                                <button type="button"
                                    class="inline-flex items-center gap-2 rounded-lg bg-[#344054] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#263443]">

                                    Send Message

                                    <x-icon name="send" class="h-4 w-4" />

                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>

@endsection
