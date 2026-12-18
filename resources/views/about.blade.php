@extends('layouts.public')

@section('title', __('About Us'))

@section('content')
    <section id="about" class="scroll-mt-24 bg-[#F8F3E9]">
        <div class="mx-auto max-w-6xl px-4 py-4 sm:px-6 sm:py-5 lg:px-8">
            <header class="mx-auto max-w-3xl text-center">
                <h1 class="text-3xl font-bold uppercase tracking-tight text-[#344054] sm:text-4xl">
                    {{ __('About Us') }}
                </h1>
                <p class="mt-1 text-sm leading-5 text-[#68717D]">
                    {{ __('Connecting sugarcane farmers, factories, and transport teams through an integrated procurement platform.') }}
                </p>
            </header>

            <figure class="mt-3 overflow-hidden rounded-2xl border border-[#E8E0D1] bg-white shadow-sm">
                <img src="{{ asset('images/canexus-company.jpeg') }}" alt="CANEXUS company office building"
                    style="height: 500px;" class="block w-full object-cover object-center" fetchpriority="high">
            </figure>
        </div>
    </section>

    <section class="bg-[#F0EADB]">
        <div class="mx-auto grid max-w-6xl items-start gap-8 px-4 py-10 sm:px-6 sm:py-12 lg:grid-cols-2 lg:px-8">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18B3E]">
                    {{ __('OUR STORY') }}
                </p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-[#344054] sm:text-3xl">
                    {{ __('Connecting the Sugarcane Supply Chain') }}
                </h2>
                <p class="mt-4 text-justify text-sm leading-7 text-[#737B84] sm:text-base">
                    {{ __('Canexus is an integrated sugarcane procurement and supply chain management platform designed to connect sugarcane farmers, sugar factories, and transport teams.') }}
                </p>
                <p class="mt-4 text-justify text-sm leading-7 text-[#737B84] sm:text-base">
                    {{ __('The platform aims to make procurement activities more organized by bringing supply requests, transportation, delivery records, and payment information into one place.') }}
                </p>
            </div>

            <aside class="rounded-2xl border border-[#E2D9C5] bg-[#FFFDF9] p-6 shadow-sm">
                <h2 class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18B3E]">
                    {{ __('PLATFORM HIGHLIGHTS') }}
                </h2>

                <dl class="mt-5 divide-y divide-[#EFE8D8]">
                    <div class="pb-4">
                        <dt class="text-sm font-bold text-[#27303F]">{{ __('Shared Supply Network') }}</dt>
                        <dd class="mt-1 text-justify text-sm leading-6 text-[#4B5565]">
                            {{ __('Brings together sugarcane farmers, sugar factories, and transport teams.') }}
                        </dd>
                    </div>

                    <div class="py-4">
                        <dt class="text-sm font-bold text-[#27303F]">{{ __('Centralized Procurement') }}</dt>
                        <dd class="mt-1 text-justify text-sm leading-6 text-[#4B5565]">
                            {{ __('Keeps supply requests and procurement updates in one organized space.') }}
                        </dd>
                    </div>

                    <div class="pt-4">
                        <dt class="text-sm font-bold text-[#27303F]">{{ __('Connected Operations') }}</dt>
                        <dd class="mt-1 text-justify text-sm leading-6 text-[#4B5565]">
                            {{ __('Links transport schedules, delivery records, and payment details smoothly.') }}
                        </dd>
                    </div>
                </dl>
            </aside>
        </div>
    </section>

    <section class="bg-[#F8F3E9]">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-12 lg:px-8">
            <h2 class="text-xl font-bold uppercase tracking-wide text-[#344054] sm:text-2xl">
                {{ __('OUR CORE VALUES') }}
            </h2>
            <div class="mt-5 grid gap-4 sm:grid-cols-3">
                @foreach ([['icon' => 'clipboard-check', 'title' => 'Organized Procurement', 'description' => 'Connect farmers with participating factories.'], ['icon' => 'chart-no-axes-combined', 'title' => 'Transparent Information', 'description' => 'Make procurement and delivery information easier to follow.'], ['icon' => 'users', 'title' => 'Connected Community', 'description' => 'Bring farmers, factories, and transport teams together.']] as $value)
                    <article class="rounded-xl border border-[#D8E0E6] bg-white p-5 text-center shadow-sm sm:p-6">
                        <span
                            class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#F5EBD3] text-[#A47C2D]">
                            <x-icon name="{{ $value['icon'] }}" class="h-6 w-6" />
                        </span>
                        <h3 class="mt-3 text-base font-bold text-[#344054]">
                            {{ __($value['title']) }}
                        </h3>
                        <p class="mt-1 text-justify text-sm leading-6 text-[#68717D]">
                            {{ __($value['description']) }}
                        </p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="bg-[#F0EADB]">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-12 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18B3E]">
                {{ __('OUR NETWORK') }}
            </p>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-[#344054] sm:text-3xl">
                {{ __('Who We Connect') }}
            </h2>
            <div class="mt-5 grid gap-4 sm:grid-cols-3">
                @foreach ([['icon' => 'sprout', 'title' => 'Sugarcane Farmers', 'description' => 'Connect with factories and submit supply requests.'], ['icon' => 'factory', 'title' => 'Sugar Factories', 'description' => 'Coordinate procurement and deliveries.'], ['icon' => 'truck', 'title' => 'Transport Teams', 'description' => 'Support transport and delivery operations.']] as $group)
                    <article class="flex items-center gap-4 rounded-xl border border-[#E8E0D1] bg-[#FCFAF5] p-4">
                        <span
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-[#F5EBD3] text-[#A47C2D]">
                            <x-icon name="{{ $group['icon'] }}" class="h-5 w-5" />
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-[#344054]">
                                {{ __($group['title']) }}
                            </h3>
                            <p class="mt-1 text-justify text-sm leading-5 text-[#68717D]">
                                {{ __($group['description']) }}
                            </p>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endsection
