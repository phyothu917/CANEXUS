@extends('layouts.public')

@section('title', __('About Us'))

@section('content')
    <style>
        .about-hero-grid,
        .about-story-grid {
            display: grid;
        }

        .about-hero-grid {
            column-gap: 3rem;
            row-gap: 2.5rem;
        }

        .about-story-grid {
            column-gap: 3rem;
            row-gap: 2rem;
        }

        @media (min-width: 640px) {
            .about-hero-caption {
                position: absolute;
                right: 1.25rem;
                bottom: -1rem;
                max-width: 20rem;
                margin-top: 0;
                box-shadow: 0 10px 15px -3px rgb(15 23 42 / 0.1), 0 4px 6px -4px rgb(15 23 42 / 0.1);
            }
        }

        @media (min-width: 1024px) {
            .about-hero-grid,
            .about-story-grid {
                grid-template-columns: repeat(12, minmax(0, 1fr));
            }

            .about-hero-grid {
                align-items: center;
            }

            .about-hero-copy {
                grid-column: span 5;
            }

            .about-hero-media {
                grid-column: span 7;
            }

            .about-story-copy,
            .about-platform-highlights {
                grid-column: span 6;
            }
        }
    </style>

    {{-- Hero Section (Text Left, Image Right) --}}
    <section id="about" class="scroll-mt-24 bg-[#F6F1E6]">
        <div class="about-hero-grid mx-auto grid items-center gap-10 px-4 py-14 sm:px-6 sm:py-16 lg:grid-cols-12 lg:gap-12 lg:px-8 lg:py-20"
            style="max-width: 1436px;">
            {{-- Left Column --}}
            <div class="about-hero-copy max-w-xl lg:col-span-5">
                <span
                    class="inline-flex items-center gap-2 rounded-full border border-[#E3DAC6] bg-[#FFFDF8] px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-[#8B6B2B]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#A47C2D]"></span>
                    {{ __('About CANEXUS') }}
                </span>

                <h1 class="mt-5 text-4xl font-bold tracking-tight text-[#1E293B] sm:text-5xl">
                    {{ __('About Us') }}
                </h1>

                <p class="mt-4 text-base leading-7 text-[#526071] sm:text-[17px]">
                    {{ __('Connecting sugarcane farmers, factories, and transport teams through an integrated procurement platform.') }}
                </p>

                <div class="mt-7">
                    <a href="#our-story"
                        class="group inline-flex items-center gap-2 rounded-lg bg-[#263443] px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#A47C2D]">
                        <span>{{ __('Discover our story') }}</span>
                        <x-icon name="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
                    </a>
                </div>
            </div>

            {{-- Right Column: Image + Overlapping Caption Card --}}
            <div class="about-hero-media lg:col-span-7">
                <figure class="relative">
                    <div class="overflow-hidden rounded-2xl border border-[#E5DEC9] bg-white shadow-md">
                        <img src="{{ asset('images/canexus-company.jpeg') }}"
                            alt="{{ __('CANEXUS company office building') }}"
                            class="w-full object-cover"
                            style="aspect-ratio: 16 / 9;" fetchpriority="high">
                    </div>

                    <figcaption
                        class="about-hero-caption mt-3 flex items-center gap-3 rounded-xl border border-[#E4DCCA] bg-[#FFFDF9] px-4 py-2.5 shadow-sm sm:absolute sm:-bottom-4 sm:right-5 sm:mt-0 sm:max-w-xs sm:shadow-lg">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#F5EBD3] text-[#8B6B2B]">
                            <x-icon name="factory" class="h-4 w-4" />
                        </span>
                        <span class="text-xs font-medium leading-snug text-[#334155]">
                            {{ __('A connected network for sugarcane procurement') }}
                        </span>
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>

    {{-- Our Story & Platform Highlights --}}
    <section id="our-story" class="scroll-mt-24 border-t border-[#ECE4D3] bg-[#F1ECE0]">
        <div class="about-story-grid mx-auto grid items-start gap-8 px-4 py-12 sm:px-6 sm:py-14 lg:grid-cols-12 lg:gap-12 lg:px-8"
            style="max-width: 1436px;">
            <div class="about-story-copy lg:col-span-6">
                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#9C7A3C]">
                    {{ __('OUR STORY') }}
                </p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-[#1E293B] sm:text-3xl">
                    {{ __('Connecting the Sugarcane Supply Chain') }}
                </h2>
                <div class="mt-4 space-y-3.5 text-sm leading-7 text-[#5A6577] sm:text-[15px]">
                    <p>
                        {{ __('Canexus is an integrated sugarcane procurement and supply chain management platform designed to connect sugarcane farmers, sugar factories, and transport teams.') }}
                    </p>
                    <p>
                        {{ __('The platform aims to make procurement activities more organized by bringing supply requests, transportation, delivery records, and payment information into one place.') }}
                    </p>
                </div>
            </div>

            <aside class="about-platform-highlights rounded-2xl border border-[#E4DCCA] bg-[#F8F4EA] p-6 lg:col-span-6">
                <h2 class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#9C7A3C]">
                    {{ __('PLATFORM HIGHLIGHTS') }}
                </h2>

                <dl class="mt-4 space-y-4">
                    @foreach ([
                        ['num' => '01', 'title' => 'Shared Supply Network', 'desc' => 'Brings together sugarcane farmers, sugar factories, and transport teams.'],
                        ['num' => '02', 'title' => 'Centralized Procurement', 'desc' => 'Keeps supply requests and procurement updates in one organized space.'],
                        ['num' => '03', 'title' => 'Connected Operations', 'desc' => 'Links transport schedules, delivery records, and payment details smoothly.'],
                    ] as $item)
                        <div class="flex items-start gap-3.5">
                            <span class="pt-0.5 font-mono text-xs font-bold text-[#8B6B2B]">
                                {{ $item['num'] }}
                            </span>
                            <div>
                                <dt class="text-sm font-semibold text-[#1E293B]">{{ __($item['title']) }}</dt>
                                <dd class="mt-0.5 text-xs leading-5 text-[#64748B]">{{ __($item['desc']) }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
            </aside>
        </div>
    </section>

    {{-- Our Core Values (Horizontal Icon-Left Cards) --}}
    <section class="border-t border-[#ECE4D3] bg-[#F6F1E6]">
        <div class="mx-auto px-4 py-12 sm:px-6 sm:py-14 lg:px-8" style="max-width: 1436px;">
            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#9C7A3C]">
                {{ __('OUR CORE VALUES') }}
            </p>

            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                @foreach ([
                    ['icon' => 'clipboard-check', 'title' => 'Organized Procurement', 'description' => 'Connect farmers with participating factories.'],
                    ['icon' => 'chart-no-axes-combined', 'title' => 'Transparent Information', 'description' => 'Make procurement and delivery information easier to follow.'],
                    ['icon' => 'users', 'title' => 'Connected Community', 'description' => 'Bring farmers, factories, and transport teams together.'],
                ] as $value)
                    <article
                        class="flex items-start gap-3.5 rounded-xl border border-[#E4DCCA] bg-[#FFFDF9] p-5 transition hover:border-[#C49A45]/60">
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#EADEC4] bg-[#F8F1E1] text-[#8B6B2B]">
                            <x-icon name="{{ $value['icon'] }}" class="h-4 w-4" />
                        </span>
                        <div>
                            <h3 class="text-sm font-semibold text-[#1E293B]">
                                {{ __($value['title']) }}
                            </h3>
                            <p class="mt-1 text-xs leading-5 text-[#64748B]">
                                {{ __($value['description']) }}
                            </p>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Who We Connect --}}
    <section class="border-t border-[#ECE4D3] bg-[#F1ECE0]">
        <div class="mx-auto px-4 py-12 sm:px-6 sm:py-14 lg:px-8" style="max-width: 1436px;">
            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#9C7A3C]">
                {{ __('OUR NETWORK') }}
            </p>
            <h2 class="mt-1.5 text-2xl font-bold tracking-tight text-[#1E293B]">
                {{ __('Who We Connect') }}
            </h2>

            <div class="mt-5 grid gap-4 sm:grid-cols-3">
                @foreach ([
                    ['icon' => 'sprout', 'title' => 'Sugarcane Farmers', 'description' => 'Connect with factories and submit supply requests.'],
                    ['icon' => 'factory', 'title' => 'Sugar Factories', 'description' => 'Coordinate procurement and deliveries.'],
                    ['icon' => 'truck', 'title' => 'Transport Teams', 'description' => 'Support transport and delivery operations.'],
                ] as $group)
                    <article
                        class="flex items-start gap-3.5 rounded-xl border border-[#E4DCCA] bg-[#FFFDF9] p-5 transition hover:border-[#C49A45]/60">
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#F5EBD3] text-[#8B6B2B]">
                            <x-icon name="{{ $group['icon'] }}" class="h-4 w-4" />
                        </span>
                        <div>
                            <h3 class="text-sm font-semibold text-[#1E293B]">
                                {{ __($group['title']) }}
                            </h3>
                            <p class="mt-1 text-xs leading-5 text-[#64748B]">
                                {{ __($group['description']) }}
                            </p>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endsection
