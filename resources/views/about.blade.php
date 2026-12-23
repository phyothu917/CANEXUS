@extends('layouts.public')

@section('title', __('About Us'))

@section('content')
    <style>
        .about-reference-grid {
            display: grid;
        }

        .about-image-collage {
            position: relative;
            min-height: 330px;
        }

        .about-main-image {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            width: 78%;
            height: 100%;
            overflow: hidden;
            border-radius: 1.25rem;
        }

        .about-side-image {
            position: absolute;
            left: 0;
            bottom: 1.25rem;
            z-index: 2;
            width: 43%;
            height: 72%;
            overflow: hidden;
            border: 5px solid #fff;
            border-radius: 1.25rem;
            box-shadow: 0 16px 35px rgb(15 23 42 / 0.12);
        }

        .about-round-image {
            position: absolute;
            right: 4%;
            bottom: -1.75rem;
            z-index: 3;
            width: 120px;
            height: 120px;
            overflow: hidden;
            border: 5px solid #fff;
            border-radius: 999px;
            box-shadow: 0 12px 28px rgb(15 23 42 / 0.14);
        }

        .about-caption-card {
            position: absolute;
            left: 2.5%;
            bottom: 0;
            z-index: 4;
            max-width: 290px;
        }

        .about-core-card {
            transition: transform 180ms ease, border-color 180ms ease, box-shadow 180ms ease;
        }

        .about-core-card:hover {
            transform: translateY(-3px);
            border-color: #CDB37B;
            box-shadow: 0 10px 24px rgb(15 23 42 / 0.07);
        }

        @media (min-width: 1024px) {
            .about-reference-grid {
                grid-template-columns: repeat(12, minmax(0, 1fr));
                align-items: center;
            }

            .about-reference-media {
                grid-column: span 7;
            }

            .about-reference-copy {
                grid-column: span 5;
            }
        }

        @media (max-width: 1023px) {
            .about-image-collage {
                min-height: 390px;
            }
        }

        @media (max-width: 639px) {
            .about-image-collage {
                min-height: 310px;
            }

            .about-main-image {
                width: 82%;
                border-radius: 1rem;
            }

            .about-side-image {
                bottom: 1rem;
                width: 48%;
                height: 68%;
                border-width: 4px;
                border-radius: 1rem;
            }

            .about-round-image {
                right: 2%;
                bottom: -1.25rem;
                width: 88px;
                height: 88px;
                border-width: 4px;
            }

            .about-caption-card {
                left: 0;
                max-width: 220px;
            }
        }
    </style>

    <section class="bg-[#F8F9FC]">
        <div class="about-reference-grid mx-auto gap-10 px-4 py-14 sm:px-6 sm:py-16 lg:gap-12 lg:px-8 lg:py-20"
            style="max-width: 1436px;">
            <div class="about-reference-media order-2 lg:order-1">
                <div class="about-image-collage">
                    <div class="about-main-image">
                        <img src="{{ asset('images/canexus-company.jpeg') }}"
                            alt="{{ __('CANEXUS company office building') }}"
                            class="h-full w-full object-cover" fetchpriority="high">
                    </div>

                    <div class="about-side-image">
                        <img src="{{ asset('images/register-sugarcane.jpg') }}"
                            alt="{{ __('Sugarcane farming') }}"
                            class="h-full w-full object-cover">
                    </div>

                    <div class="about-round-image">
                        <img src="{{ asset('images/sugarcane-bg.jpg') }}"
                            alt="{{ __('Sugarcane field') }}"
                            class="h-full w-full object-cover">
                    </div>

                    <div class="about-caption-card flex items-center gap-3 rounded-xl border border-[#ECE5D7] bg-white px-4 py-3 shadow-lg">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#F3E7D1] text-[#A47C2D]">
                            <x-icon name="factory" class="h-5 w-5" />
                        </span>
                        <span class="text-xs font-semibold leading-5 text-[#344054]">
                            {{ __('A connected network for sugarcane procurement') }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="about-reference-copy order-1 max-w-xl lg:order-2">
                <span class="inline-flex items-center gap-2 rounded-full border border-[#E7DFC9] bg-[#FCFDFE] px-3 py-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-[#A47C2D]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#A47C2D]"></span>
                    {{ __('About CANEXUS') }}
                </span>

                <h2 class="mt-5 text-3xl font-semibold leading-[1.12] tracking-tight text-[#344054] sm:text-[38px]">
                    {{ __('Empowering Sugarcane Ecosystems,') }}
                    <br>
                    {{ __('Connecting Communities') }}
                </h2>

                <h1 class="mt-1 text-4xl font-bold tracking-tight text-[#1E293B] sm:text-5xl">
                    {{ __('About Us') }}
                </h1>

                <p class="mt-5 max-w-lg text-[15px] leading-7 text-[#526071]">
                    {{ __('Canexus is an integrated procurement and digital supply chain platform connecting sugarcane farmers, processing factories, and transport networks across the region. We streamline trade, ensure transparency, and drive sustainable growth for agricultural communities.') }}
                </p>

                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="#our-story"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#263443] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#A47C2D]">
                        {{ __('Discover our story') }}
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                    <a href="#our-values"
                        class="inline-flex items-center justify-center rounded-lg border border-[#D8DDE5] bg-white px-5 py-3 text-sm font-semibold text-[#344054] transition hover:border-[#A47C2D] hover:text-[#A47C2D]">
                        {{ __('Our Mission & Values') }}
                    </a>
                </div>

                <div class="mt-7 grid grid-cols-1 gap-2 border-t border-[#ECE7DD] pt-5 text-xs text-[#526071] sm:grid-cols-3">
                    <p><strong class="text-[#344054]">3,500+</strong> {{ __('Farmers Connected') }}</p>
                    <p><strong class="text-[#344054]">50+</strong> {{ __('Processing Factories') }}</p>
                    <p><strong class="text-[#344054]">120k+</strong> {{ __('Tons Transported') }}</p>
                </div>
            </div>
        </div>
    </section>

    <section id="our-values" class="scroll-mt-24 border-t border-[#E6E8EC] bg-white">
        <div class="mx-auto px-4 py-10 sm:px-6 sm:py-12 lg:px-8" style="max-width: 1436px;">
            <div class="flex items-end justify-between gap-6">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#A47C2D]">
                        {{ __('Our Core Values') }}
                    </p>
                    <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#344054]">
                        {{ __('What We Do') }}
                    </h2>
                </div>
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-3">
                @foreach ([
                    ['icon' => 'shield-check', 'title' => 'Transparent Procurement', 'description' => 'Clear, trustworthy procurement for every partner.'],
                    ['icon' => 'users', 'title' => 'Farmer Empowerment', 'description' => 'Better access to markets and supply opportunities.'],
                    ['icon' => 'truck', 'title' => 'Optimized Logistics', 'description' => 'Connected planning for faster, reliable deliveries.'],
                ] as $value)
                    <article class="about-core-card flex items-start gap-4 rounded-xl border border-[#E3E6EA] bg-[#FCFCFD] p-5">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-[#E9D9B6] bg-[#FBF7EC] text-[#A47C2D]">
                            <x-icon name="{{ $value['icon'] }}" class="h-5 w-5" />
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-[#344054]">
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

    <section id="our-story" class="scroll-mt-24 border-t border-[#E8E5DE] bg-[#F7F4EC]">
        <div class="mx-auto grid gap-8 px-4 py-12 sm:px-6 sm:py-14 lg:grid-cols-12 lg:gap-12 lg:px-8"
            style="max-width: 1436px;">
            <div class="lg:col-span-6">
                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#A47C2D]">
                    {{ __('Our Story') }}
                </p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-[#344054]">
                    {{ __('Connecting the Sugarcane Supply Chain') }}
                </h2>
                <div class="mt-4 space-y-3 text-sm leading-7 text-[#5A6577]">
                    <p>{{ __('Canexus is an integrated sugarcane procurement and supply chain management platform designed to connect sugarcane farmers, sugar factories, and transport teams.') }}</p>
                    <p>{{ __('The platform brings supply requests, transportation, delivery records, and payment information into one organized digital experience.') }}</p>
                </div>
            </div>

            <aside class="rounded-2xl border border-[#E4DCCA] bg-white p-6 lg:col-span-6">
                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#A47C2D]">
                    {{ __('Platform Highlights') }}
                </p>
                <dl class="mt-4 space-y-4">
                    @foreach ([
                        ['num' => '01', 'title' => 'Shared Supply Network', 'desc' => 'Brings together sugarcane farmers, sugar factories, and transport teams.'],
                        ['num' => '02', 'title' => 'Centralized Procurement', 'desc' => 'Keeps supply requests and procurement updates in one organized space.'],
                        ['num' => '03', 'title' => 'Connected Operations', 'desc' => 'Links transport schedules, delivery records, and payment details smoothly.'],
                    ] as $item)
                        <div class="flex items-start gap-4">
                            <span class="font-mono text-xs font-bold text-[#A47C2D]">{{ $item['num'] }}</span>
                            <div>
                                <dt class="text-sm font-semibold text-[#344054]">{{ __($item['title']) }}</dt>
                                <dd class="mt-0.5 text-xs leading-5 text-[#64748B]">{{ __($item['desc']) }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
            </aside>
        </div>
    </section>
@endsection
