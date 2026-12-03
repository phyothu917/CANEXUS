@extends('layouts.public')

@section('title', 'Home')

@section('content')

    {{-- ============================================================
     1. HERO SECTION
============================================================ --}}

    <section class="relative isolate min-h-[680px] overflow-hidden bg-[#263B2B]">

        {{-- Background Image --}}

        <div class="absolute inset-0 -z-20">
            <img src="{{ asset('images/canexus-hero.jpg') }}" alt="Sugarcane plantation and sugar factory"
                class="h-full w-full object-cover">
        </div>

        {{-- Image Overlay --}}

        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-[#17291D]/85 via-[#17291D]/45 to-[#17291D]/10"></div>


        {{-- Hero Container --}}

        <div
            class="relative mx-auto grid min-h-[680px] max-w-7xl items-center gap-8 px-4 py-16 sm:px-6 lg:grid-cols-[1.3fr_0.7fr] lg:px-8 lg:py-12">

            {{-- Hero Content --}}

            <div class="relative z-10 max-w-2xl text-white">

                <span
                    class="inline-flex items-center gap-2 rounded-full border border-white/30 bg-white/10 px-4 py-2 text-xs font-semibold tracking-wide text-[#F5E5B3] backdrop-blur">

                    <span class="h-2 w-2 rounded-full bg-[#D6B94F]"></span>

                    INTEGRATED SUGARCANE PROCUREMENT PLATFORM

                </span>


                <h1 class="mt-7 text-4xl font-bold leading-tight tracking-tight sm:text-5xl lg:text-6xl">

                    Connecting Sugarcane Farmers and Factories and Transport Teams.

                </h1>


                <p class="mt-6 max-w-xl text-base leading-7 text-white/85 sm:text-lg">

                    A smarter way to connect sugarcane farmers, sugar factories,
                    and transport teams through one integrated platform.

                </p>


                <div class="mt-9 flex flex-wrap gap-4">

                    <a href="#factories"
                        class="inline-flex items-center gap-2 rounded-full bg-[#D6B94F] px-6 py-3 text-sm font-bold text-[#263323] shadow-md transition hover:-translate-y-0.5 hover:bg-[#E5CE70]">

                        Explore Factories

                        <x-icon name="arrow-right" class="h-4 w-4" />

                    </a>


                    <a href="#about"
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

        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">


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


                <a href="#factories"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-[#A47C2D] hover:underline">

                    View All Factories

                    <x-icon name="arrow-right" class="h-4 w-4" />

                </a>

            </div>


            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">

                @foreach ([['name' => 'Shwe Min Sugar Factory', 'location' => 'Factory Location', 'status' => 'Procurement Open'], ['name' => 'Myanma Sugar Factory', 'location' => 'Factory Location', 'status' => 'Coming Soon'], ['name' => 'Central Sugar Factory', 'location' => 'Factory Location', 'status' => 'Procurement Open']] as $factory)
                    <article
                        class="group overflow-hidden rounded-xl border border-[#E8E0D1] bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg">

                        {{-- Factory Image Placeholder --}}

                        <div class="relative h-40 overflow-hidden bg-[#E5E0D6]">

                            <div class="flex h-full items-center justify-center">

                                <x-icon name="factory" class="h-12 w-12 text-[#B9B3A6]" />

                            </div>

                            <span
                                class="absolute left-4 top-4 rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-[#596273]">
                                Participating Factory
                            </span>

                        </div>


                        <div class="p-5">

                            <h3 class="font-bold text-[#344054] transition group-hover:text-[#A47C2D]">
                                {{ $factory['name'] }}
                            </h3>


                            <div class="mt-3 flex items-center gap-2 text-sm text-[#81847F]">

                                <x-icon name="map-pin" class="h-4 w-4" />

                                {{ $factory['location'] }}

                            </div>


                            <div class="mt-5 flex items-center justify-between border-t border-[#EEE9DF] pt-4">

                                <span
                                    class="rounded-full px-3 py-1 text-xs font-semibold
                                {{ $factory['status'] === 'Procurement Open' ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-700' }}">

                                    {{ $factory['status'] }}

                                </span>


                                <a href="#factories"
                                    class="inline-flex items-center gap-1 text-sm font-semibold text-[#A47C2D]">

                                    View Details

                                    <x-icon name="arrow-right" class="h-4 w-4" />

                                </a>

                            </div>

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

        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">


            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">

                <div>

                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18B3E]">
                        MARKET INFORMATION
                    </p>

                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-[#344054] sm:text-3xl">
                        Latest Sugarcane Market Prices
                    </h2>

                    <p class="mt-3 text-sm text-[#7B7D78]">
                        Stay informed about published sugar market information.
                    </p>

                </div>


                <a href="#market-price"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-[#A47C2D] hover:underline">

                    View Market Prices

                    <x-icon name="arrow-right" class="h-4 w-4" />

                </a>

            </div>


            <div class="grid gap-6 md:grid-cols-3">

                @foreach ([['location' => 'Market Area One', 'price' => '185,000'], ['location' => 'Market Area Two', 'price' => '188,000'], ['location' => 'Market Area Three', 'price' => '192,000']] as $market)
                    <article
                        class="rounded-xl border border-[#E6DDCE] border-t-4 border-t-[#C49A45] bg-white p-6 shadow-sm transition hover:shadow-md">

                        <div class="flex items-center justify-between">

                            <h3 class="text-sm font-semibold text-[#344054]">
                                {{ $market['location'] }}
                            </h3>

                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#F5EBD3] text-[#A47C2D]">
                                <x-icon name="trending-up" class="h-5 w-5" />
                            </span>

                        </div>


                        <div class="mt-6">

                            <p class="text-3xl font-bold tracking-tight text-[#344054]">
                                {{ $market['price'] }}
                            </p>

                            <p class="mt-1 text-sm text-[#81847F]">
                                MMK / Ton
                            </p>

                        </div>


                        <div class="mt-5 border-t border-[#EEE9DF] pt-4">

                            <span
                                class="inline-flex rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">
                                Sample Price
                            </span>

                            <p class="mt-3 text-xs text-[#96958F]">
                                Illustrative data only. Actual published prices will be displayed here.
                            </p>

                        </div>

                    </article>
                @endforeach

            </div>

        </div>

    </section>



    {{-- ============================================================
     4. KNOWLEDGE AND FARMING GUIDES
============================================================ --}}

    <section id="knowledge" class="scroll-mt-24 bg-[#F8F3E9]">

        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">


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


                <a href="#knowledge" class="text-sm font-semibold text-[#A47C2D] hover:underline">
                    View Articles →
                </a>

            </div>


            <div class="grid gap-6 md:grid-cols-3">

                @foreach ([['category' => 'Farming Guide', 'title' => 'Sugarcane Cultivation Practices', 'description' => 'Learn about planting, crop care, and better farming practices.', 'icon' => 'sprout'], ['category' => 'Procurement Guide', 'title' => 'Understanding Procurement', 'description' => 'Understand supply requests, acceptance, and delivery procedures.', 'icon' => 'clipboard-list'], ['category' => 'Farmer Guide', 'title' => 'Harvesting and Quality Management', 'description' => 'Discover useful tips for preparing sugarcane for delivery.', 'icon' => 'wheat']] as $guide)
                    <article
                        class="group overflow-hidden rounded-xl border border-[#E8E0D1] bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg">

                        <div class="flex h-36 items-center justify-center bg-[#E9E2D5]">

                            <x-icon name="{{ $guide['icon'] }}" class="h-12 w-12 text-[#A47C2D]" />

                        </div>


                        <div class="p-5">

                            <span class="rounded-md bg-[#F5EBD3] px-3 py-1 text-xs font-semibold text-[#98732D]">
                                {{ $guide['category'] }}
                            </span>


                            <h3 class="mt-4 font-bold text-[#344054] group-hover:text-[#A47C2D]">
                                {{ $guide['title'] }}
                            </h3>


                            <p class="mt-3 text-sm leading-6 text-[#81847F]">
                                {{ $guide['description'] }}
                            </p>


                            <a href="#knowledge"
                                class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-[#A47C2D]">

                                Read Article

                                <x-icon name="arrow-right" class="h-4 w-4" />

                            </a>

                        </div>

                    </article>
                @endforeach

            </div>

        </div>

    </section>



    {{-- ============================================================
     5. COMMUNITY
============================================================ --}}

    <section class="bg-[#F0EADB]">

        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">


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

        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">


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

        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">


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

        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">

            <div class="grid gap-12 lg:grid-cols-2">


                {{-- ABOUT CANEXUS --}}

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



                {{-- CONTACT FORM --}}

                <div id="contact" class="scroll-mt-24">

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


                    <div class="mt-6 rounded-xl border border-[#E8E0D1] bg-white p-6 shadow-sm">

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

    </section>

@endsection
