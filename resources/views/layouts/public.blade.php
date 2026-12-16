<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Home') - {{ config('app.name', 'Canexus') }}</title>

    <script>
        (function() {
            const dark = localStorage.getItem('theme') === 'dark';
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', dark);
        }());
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="icon" type="image/png" href="{{ asset('rbac-logo.png') }}?v=1">

    @stack('styles')
</head>

<body class="min-h-screen bg-[#F8F3E9] font-sans text-[#344054] antialiased">

    <div class="flex min-h-screen flex-col">

        {{-- ================= NAVBAR ================= --}}

        <header class="sticky top-0 z-50 border-b border-[#E7DECD] bg-[#EFDEBB]/95 shadow-sm backdrop-blur">

            @php
                $activeRoleName = strtolower(($activeRole ?? null)?->name ?? '');
                $showFarmerNotifications = auth()->check() && strtolower(auth()->user()->role?->name ?? '') === 'user';
                $unreadFarmerNotificationCount = $showFarmerNotifications
                    ? auth()->user()->unreadNotifications()->count()
                    : 0;
                $isMyActivitiesActive = request()->routeIs(
                    'farms.*',
                    'supply-requests.*',
                    'my-deliveries.*',
                    'my-payments.*',
                    'payments.*',
                );
            @endphp

            <nav x-data="{
                mobileOpen: false,
                languageOpen: false,
                profileOpen: false,
                mobileActivitiesOpen: false,
            
                activeNav: @js(
                    request()->routeIs('knowledge.*')
                        ? 'knowledge'
                        : (request()->routeIs('factories.*')
                            ? 'factories'
                            : (request()->routeIs('home')
                                ? (request()->query('section') ?: 'home')
                                : ''))
                ),
            
                init() {
                    const sections = [
                        'factories',
                        'market-price',
                        'knowledge',
                        'about',
                        'contact'
                    ];
            
                    const observer = new IntersectionObserver((entries) => {
                        const visible = entries
                            .filter(entry => entry.isIntersecting)
                            .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
            
                        if (visible.length) {
                            this.activeNav = visible[0].target.id;
                        }
                    }, {
                        rootMargin: '-20% 0px -65% 0px',
                        threshold: 0
                    });
            
                    sections.forEach(id => {
                        const section = document.getElementById(id);
            
                        if (section) {
                            observer.observe(section);
                        }
                    });
            
                    window.addEventListener('hashchange', () => {
                        this.activeNav = window.location.hash.replace('#', '') || 'home';
                    });
            
                    window.addEventListener('scroll', () => {
                        if (@js(request()->routeIs('home')) && window.scrollY < 200 && !window.location.hash) {
                            this.activeNav = 'home';
                        }
                    });
                }
            }" class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" aria-label="Main navigation">

                {{-- ================= TOP ROW ================= --}}

                <div class="flex min-h-[72px] items-center justify-between gap-4">

                    {{-- LOGO --}}

                    <a href="{{ route('home') }}" class="flex shrink-0 items-center">
                        <span class="text-xl font-bold tracking-[0.12em] text-[#344054] sm:text-2xl">
                            CANEXUS
                        </span>
                    </a>


                    {{-- DESKTOP SEARCH --}}

                    <form action="{{ route('home') }}" method="GET"
                        class="relative hidden h-10 w-full max-w-sm items-center rounded-lg bg-[#F1EADB] p-1.5 transition-all duration-300 focus-within:bg-[#EDE3D1] lg:flex">

                        <input type="search" name="search" value="{{ request('search') }}"
                            placeholder="Search factories..." aria-label="Search factories"
                            class="h-9 w-full border-0 bg-transparent py-2 pl-3 pr-12 text-sm text-[#344054] outline-none ring-0 placeholder:text-[#9A958A] focus:border-0 focus:ring-0">

                        <button type="submit" aria-label="Submit search"
                            class="absolute right-[5px] top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-md bg-[#344054] text-white transition hover:bg-[#A47C2D] active:scale-95">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                aria-hidden="true">
                                <circle cx="11" cy="11" r="7.5" />
                                <path d="m16.5 16.5 4 4" />
                            </svg>
                        </button>

                    </form>


                    {{-- RIGHT SIDE ACTIONS --}}

                    <div class="hidden shrink-0 items-center gap-3 lg:flex">

                        @if ($showFarmerNotifications)
                            <a href="{{ route('farmer.notifications.index') }}"
                                aria-label="Notifications{{ $unreadFarmerNotificationCount > 0 ? ', ' . $unreadFarmerNotificationCount . ' unread' : '' }}"
                                title="Notifications" @class([
                                    'relative flex h-9 w-9 items-center justify-center rounded-lg transition hover:bg-[#EEE6D8] hover:text-[#A47C2D]',
                                    'bg-[#EEE6D8] text-[#A47C2D]' => request()->routeIs(
                                        'farmer.notifications.*'),
                                    'text-[#596273]' => !request()->routeIs('farmer.notifications.*'),
                                ])>
                                <span class="relative inline-flex h-5 w-5 items-center justify-center">
                                    <x-icon name="bell" class="h-5 w-5" />
                                    @if ($unreadFarmerNotificationCount > 0)
                                        <span
                                            style="position: absolute; top: -4px; right: -6px; width: 16px; height: 16px; min-width: 16px; border-radius: 9999px; background-color: #DC2626; color: #FFFFFF; font-size: 10px; font-weight: 700; line-height: 1; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 0 0 1.5px #EFDEBB;"
                                            class="pointer-events-none z-10">
                                            {{ $unreadFarmerNotificationCount > 99 ? '99+' : $unreadFarmerNotificationCount }}
                                        </span>
                                    @endif
                                </span>
                            </a>
                        @endif
                        {{-- LANGUAGE DROPDOWN --}}

                        <div class="relative">

                            <button type="button" @click="languageOpen = !languageOpen"
                                @click.outside="languageOpen = false" :aria-expanded="languageOpen"
                                class="flex items-center gap-2 rounded-lg px-2 py-2 text-sm font-medium text-[#344054] transition hover:bg-[#EEE6D8]">

                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-[#A47C2D]"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10" />
                                    <path d="M2 12h20" />
                                    <path
                                        d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
                                </svg>

                                {{ app()->getLocale() === 'my' ? 'MM' : 'EN' }}

                                <x-icon name="chevron-down" class="h-4 w-4" />

                            </button>

                            <div x-cloak x-show="languageOpen" x-transition
                                class="absolute right-0 mt-2 w-40 rounded-xl border border-[#E7DECD] bg-white p-1.5 shadow-lg">

                                <a href="{{ request()->fullUrlWithQuery(['locale' => 'en']) }}"
                                    class="block rounded-lg px-3 py-2 text-sm text-[#344054] hover:bg-[#F8F3E9]">
                                    English
                                </a>

                                <a href="{{ request()->fullUrlWithQuery(['locale' => 'my']) }}"
                                    class="block rounded-lg px-3 py-2 text-sm text-[#344054] hover:bg-[#F8F3E9]">
                                    မြန်မာ
                                </a>

                            </div>

                        </div>


                        {{-- AUTHENTICATION / PROFILE --}}

                        @guest

                            <a href="{{ route('login') }}"
                                class="rounded-lg px-3 py-2 text-sm font-semibold text-[#344054] transition hover:text-[#B18B3E]">
                                Login
                            </a>

                            <a href="{{ route('register') }}"
                                class="flex h-10 items-center justify-center rounded-lg bg-[#344054] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#AD8438]">
                                Register
                            </a>
                        @else
                            <div class="relative">

                                <button type="button" @click="profileOpen = !profileOpen"
                                    @click.outside="profileOpen = false" :aria-expanded="profileOpen"
                                    class="flex items-center gap-2 rounded-lg px-3 py-2 transition hover:bg-[#EEE6D8]">

                                    <span
                                        class="flex h-9 w-9 items-center justify-center rounded-full bg-[#E9D8B1] text-sm font-bold text-[#795B27]">
                                        {{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
                                    </span>

                                    <span class="max-w-28 truncate text-sm font-semibold text-[#344054]">
                                        {{ auth()->user()->name }}
                                    </span>

                                    <x-icon name="chevron-down" class="h-4 w-4" />

                                </button>


                                {{-- PROFILE DROPDOWN --}}

                                <div x-cloak x-show="profileOpen" x-transition
                                    class="absolute right-0 mt-2 w-56 rounded-xl border border-[#E7DECD] bg-white p-2 shadow-lg">

                                    <div class="border-b border-[#EEE9DF] px-3 py-2">

                                        <p class="truncate text-sm font-semibold text-[#344054]">
                                            {{ auth()->user()->name }}
                                        </p>

                                        <p class="truncate text-xs text-[#8A8F98]">
                                            {{ auth()->user()->email }}
                                        </p>

                                    </div>

                                    <a href="{{ route('profile.edit') }}"
                                        class="mt-1 flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-[#596273] hover:bg-[#F8F3E9]">
                                        <x-icon name="user-round" class="h-4 w-4" />
                                        My Profile
                                    </a>


                                    <div class="my-1 border-t border-[#EEE9DF]"></div>

                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf

                                        <button type="submit"
                                            class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50">
                                            <x-icon name="log-out" class="h-4 w-4" />
                                            Logout
                                        </button>
                                    </form>

                                </div>

                            </div>

                        @endguest

                    </div>


                    {{-- MOBILE MENU BUTTON --}}

                    <button type="button" @click="mobileOpen = !mobileOpen"
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-[#344054] hover:bg-[#EEE6D8] lg:hidden"
                        aria-label="Toggle navigation">
                        <x-icon name="menu" x-show="!mobileOpen" class="h-6 w-6" />
                        <x-icon name="x" x-show="mobileOpen" class="h-6 w-6" />
                    </button>

                </div>


                {{-- ================= DESKTOP SECOND ROW ================= --}}

                <div class="hidden border-t border-[#E2D3B6] md:block">

                    <div class="flex min-h-[52px] gap-6 xl:gap-8">

                        <a href="{{ route('home') }}" @click="activeNav = 'home'"
                            :class="activeNav === 'home'
                                ?
                                'font-bold text-[#B18B3E]' :
                                'font-medium text-[#596273]'"
                            :aria-current="activeNav === 'home' ? 'page' : null"
                            class="py-3 text-sm no-underline transition hover:text-[#B18B3E] hover:no-underline">
                            Home
                        </a>

                        <a href="{{ route('home') }}#factories" @click="activeNav = 'factories'"
                            :class="activeNav === 'factories'
                                ?
                                'font-bold text-[#B18B3E]' :
                                'font-medium text-[#596273]'"
                            :aria-current="activeNav === 'factories' ? 'page' : null"
                            class="py-3 text-sm no-underline transition hover:text-[#B18B3E] hover:no-underline">
                            Factories
                        </a>

                        <a href="{{ route('home') }}#market-price" @click="activeNav = 'market-price'"
                            :class="activeNav === 'market-price'
                                ?
                                'font-bold text-[#B18B3E]' :
                                'font-medium text-[#596273]'"
                            :aria-current="activeNav === 'market-price' ? 'page' : null"
                            class="py-3 text-sm no-underline transition hover:text-[#B18B3E] hover:no-underline">
                            Market Price
                        </a>

                        <a href="{{ route('home') }}#knowledge" @click="activeNav = 'knowledge'"
                            :class="activeNav === 'knowledge'
                                ?
                                'font-bold text-[#B18B3E]' :
                                'font-medium text-[#596273]'"
                            :aria-current="activeNav === 'knowledge' ? 'page' : null"
                            class="py-3 text-sm no-underline transition hover:text-[#B18B3E] hover:no-underline">
                            Knowledge
                        </a>

                        <a href="{{ route('home') }}#about" @click="activeNav = 'about'"
                            :class="activeNav === 'about'
                                ?
                                'font-bold text-[#B18B3E]' :
                                'font-medium text-[#596273]'"
                            :aria-current="activeNav === 'about' ? 'page' : null"
                            class="py-3 text-sm no-underline transition hover:text-[#B18B3E] hover:no-underline">
                            About
                        </a>

                        <a href="{{ route('home') }}#contact" @click="activeNav = 'contact'"
                            :class="activeNav === 'contact'
                                ?
                                'font-bold text-[#B18B3E]' :
                                'font-medium text-[#596273]'"
                            :aria-current="activeNav === 'contact' ? 'page' : null"
                            class="py-3 text-sm no-underline transition hover:text-[#B18B3E] hover:no-underline">
                            Contact Us
                        </a>


                        {{-- MY ACTIVITIES: AUTHENTICATED USERS ONLY --}}

                        @auth

                            <div x-data="{ activitiesOpen: false }" class="relative">

                                <button type="button" @click="activitiesOpen = !activitiesOpen"
                                    @click.outside="activitiesOpen = false" :aria-expanded="activitiesOpen"
                                    :class="(activitiesOpen || @js($isMyActivitiesActive)) ?
                                    'font-bold text-[#B18B3E]' :
                                    'font-medium text-[#596273]'"
                                    class="flex items-center gap-1 py-3 text-sm no-underline transition hover:text-[#B18B3E]">
                                    My Activities

                                    <x-icon name="chevron-down" class="h-4 w-4 transition-transform"
                                        x-bind:class="activitiesOpen ? 'rotate-180' : ''" />
                                </button>

                                <div x-cloak x-show="activitiesOpen" x-transition
                                    class="absolute left-0 top-full z-50 mt-1 w-52 rounded-xl border border-[#E7DECD] bg-white p-2 shadow-lg">

                                    <a href="{{ route('farms.index') }}" @class([
                                        'flex items-center gap-2 rounded-lg px-3 py-2.5 text-sm transition hover:bg-[#F8F3E9] hover:text-[#A47C2D]',
                                        'bg-[#F8F3E9] font-semibold text-[#725A2C]' => request()->routeIs(
                                            'farms.*'),
                                        'text-[#596273]' => !request()->routeIs('farms.*'),
                                    ])
                                        @if (request()->routeIs('farms.*')) aria-current="page" @endif>
                                        <x-icon name="sprout" class="h-4 w-4" />
                                        My Farms
                                    </a>

                                    <a href="{{ route('supply-requests.index') }}" @class([
                                        'flex items-center gap-2 rounded-lg px-3 py-2.5 text-sm transition hover:bg-[#F8F3E9] hover:text-[#A47C2D]',
                                        'bg-[#F8F3E9] font-semibold text-[#725A2C]' => request()->routeIs(
                                            'supply-requests.*'),
                                        'text-[#596273]' => !request()->routeIs('supply-requests.*'),
                                    ])
                                        @if (request()->routeIs('supply-requests.*')) aria-current="page" @endif>
                                        <x-icon name="file-text" class="h-4 w-4" />
                                        My Requests
                                    </a>

                                    <a href="{{ route('my-deliveries.index') }}" @class([
                                        'flex items-center gap-2 rounded-lg px-3 py-2.5 text-sm transition hover:bg-[#F8F3E9] hover:text-[#A47C2D]',
                                        'bg-[#F8F3E9] font-semibold text-[#725A2C]' => request()->routeIs(
                                            'my-deliveries.*'),
                                        'text-[#596273]' => !request()->routeIs('my-deliveries.*'),
                                    ])
                                        @if (request()->routeIs('my-deliveries.*')) aria-current="page" @endif>
                                        <x-icon name="truck" class="h-4 w-4" />
                                        My Deliveries
                                    </a>

                                    <a href="{{ route('my-payments.index') }}" @class([
                                        'flex items-center gap-2 rounded-lg px-3 py-2.5 text-sm transition hover:bg-[#F8F3E9] hover:text-[#A47C2D]',
                                        'bg-[#F8F3E9] font-semibold text-[#725A2C]' => request()->routeIs(
                                            'my-payments.*'),
                                        'text-[#596273]' => !request()->routeIs('my-payments.*'),
                                    ])
                                        @if (request()->routeIs('my-payments.*')) aria-current="page" @endif>
                                        <x-icon name="wallet" class="h-4 w-4" />
                                        My Payments
                                    </a>

                                </div>

                            </div>

                        @endauth

                    </div>

                </div>


                {{-- ================= MOBILE MENU ================= --}}

                <div x-cloak x-show="mobileOpen" x-transition class="border-t border-[#E7DECD] py-5 lg:hidden">

                    {{-- MOBILE SEARCH --}}

                    <form action="{{ route('home') }}" method="GET"
                        class="mb-4 flex items-center overflow-hidden rounded-lg border border-[#DED3BF] bg-white focus-within:border-[#C49A45] focus-within:ring-1 focus-within:ring-[#C49A45]">

                        <input type="search" name="search" value="{{ request('search') }}"
                            placeholder="Search factories..." aria-label="Search factories"
                            class="min-w-0 flex-1 border-0 bg-transparent py-2.5 pl-3 pr-2 text-sm text-[#344054] outline-none ring-0 placeholder:text-[#A4A49E] focus:border-0 focus:ring-0">

                        <button type="submit" aria-label="Submit search"
                            class="flex h-10 w-12 shrink-0 items-center justify-center border-l border-[#E7DECD] bg-[#F8F3E9] text-[#A47C2D] transition hover:bg-[#EFE3CC]">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.35-4.35" />
                            </svg>
                        </button>

                    </form>


                    {{-- MOBILE NAVIGATION LINKS --}}

                    <div class="flex flex-col gap-1">

                        <a href="{{ route('home') }}" @click="activeNav = 'home'; mobileOpen = false"
                            :class="activeNav === 'home'
                                ?
                                'bg-[#EEE6D8] font-bold text-[#B18B3E]' :
                                'text-[#596273]'"
                            :aria-current="activeNav === 'home' ? 'page' : null"
                            class="rounded-lg px-3 py-2.5 text-sm no-underline transition hover:bg-[#EEE6D8] hover:text-[#B18B3E] hover:no-underline">
                            Home
                        </a>

                        <a href="{{ route('home') }}#factories" @click="activeNav = 'factories'; mobileOpen = false"
                            :class="activeNav === 'factories'
                                ?
                                'bg-[#EEE6D8] font-bold text-[#B18B3E]' :
                                'text-[#596273]'"
                            :aria-current="activeNav === 'factories' ? 'page' : null"
                            class="rounded-lg px-3 py-2.5 text-sm no-underline transition hover:bg-[#EEE6D8] hover:text-[#B18B3E] hover:no-underline">
                            Factories
                        </a>

                        <a href="{{ route('home') }}#market-price"
                            @click="activeNav = 'market-price'; mobileOpen = false"
                            :class="activeNav === 'market-price'
                                ?
                                'bg-[#EEE6D8] font-bold text-[#B18B3E]' :
                                'text-[#596273]'"
                            :aria-current="activeNav === 'market-price' ? 'page' : null"
                            class="rounded-lg px-3 py-2.5 text-sm no-underline transition hover:bg-[#EEE6D8] hover:text-[#B18B3E] hover:no-underline">
                            Market Price
                        </a>

                        <a href="{{ route('home') }}#knowledge" @click="activeNav = 'knowledge'; mobileOpen = false"
                            :class="activeNav === 'knowledge'
                                ?
                                'bg-[#EEE6D8] font-bold text-[#B18B3E]' :
                                'text-[#596273]'"
                            :aria-current="activeNav === 'knowledge' ? 'page' : null"
                            class="rounded-lg px-3 py-2.5 text-sm no-underline transition hover:bg-[#EEE6D8] hover:text-[#B18B3E] hover:no-underline">
                            Knowledge
                        </a>

                        <a href="{{ route('home') }}#about" @click="activeNav = 'about'; mobileOpen = false"
                            :class="activeNav === 'about'
                                ?
                                'bg-[#EEE6D8] font-bold text-[#B18B3E]' :
                                'text-[#596273]'"
                            :aria-current="activeNav === 'about' ? 'page' : null"
                            class="rounded-lg px-3 py-2.5 text-sm no-underline transition hover:bg-[#EEE6D8] hover:text-[#B18B3E] hover:no-underline">
                            About
                        </a>

                        <a href="{{ route('home') }}#contact" @click="activeNav = 'contact'; mobileOpen = false"
                            :class="activeNav === 'contact'
                                ?
                                'bg-[#EEE6D8] font-bold text-[#B18B3E]' :
                                'text-[#596273]'"
                            :aria-current="activeNav === 'contact' ? 'page' : null"
                            class="rounded-lg px-3 py-2.5 text-sm no-underline transition hover:bg-[#EEE6D8] hover:text-[#B18B3E] hover:no-underline">
                            Contact Us
                        </a>


                        {{-- MOBILE MY ACTIVITIES --}}

                        @auth

                            <div class="mt-1">

                                <button type="button" @click="mobileActivitiesOpen = !mobileActivitiesOpen"
                                    :aria-expanded="mobileActivitiesOpen"
                                    :class="(mobileActivitiesOpen || @js($isMyActivitiesActive)) ?
                                    'bg-[#EEE6D8] font-semibold text-[#725A2C]' :
                                    'font-medium text-[#596273]'"
                                    class="flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-left text-sm transition hover:bg-[#EEE6D8]">

                                    <span>My Activities</span>

                                    <x-icon name="chevron-down" class="h-4 w-4 transition-transform"
                                        x-bind:class="mobileActivitiesOpen ? 'rotate-180' : ''" />

                                </button>

                                <div x-cloak x-show="mobileActivitiesOpen" x-transition
                                    class="ml-4 mt-1 space-y-1 border-l-2 border-[#C49A45] pl-3">

                                    <a href="{{ route('farms.index') }}" @class([
                                        'flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-[#EEE6D8]',
                                        'bg-[#EEE6D8] font-semibold text-[#725A2C]' => request()->routeIs(
                                            'farms.*'),
                                        'text-[#596273]' => !request()->routeIs('farms.*'),
                                    ])
                                        @if (request()->routeIs('farms.*')) aria-current="page" @endif>
                                        <x-icon name="sprout" class="h-4 w-4" />
                                        My Farms
                                    </a>

                                    <a href="{{ route('supply-requests.index') }}" @class([
                                        'flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-[#EEE6D8]',
                                        'bg-[#EEE6D8] font-semibold text-[#725A2C]' => request()->routeIs(
                                            'supply-requests.*'),
                                        'text-[#596273]' => !request()->routeIs('supply-requests.*'),
                                    ])
                                        @if (request()->routeIs('supply-requests.*')) aria-current="page" @endif>
                                        <x-icon name="file-text" class="h-4 w-4" />
                                        My Requests
                                    </a>

                                    <a href="{{ route('my-deliveries.index') }}" @class([
                                        'flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-[#EEE6D8]',
                                        'bg-[#EEE6D8] font-semibold text-[#725A2C]' => request()->routeIs(
                                            'my-deliveries.*'),
                                        'text-[#596273]' => !request()->routeIs('my-deliveries.*'),
                                    ])
                                        @if (request()->routeIs('my-deliveries.*')) aria-current="page" @endif>
                                        <x-icon name="truck" class="h-4 w-4" />
                                        My Deliveries
                                    </a>

                                    <a href="{{ route('my-payments.index') }}" @class([
                                        'flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-[#EEE6D8]',
                                        'bg-[#EEE6D8] font-semibold text-[#725A2C]' => request()->routeIs(
                                            'my-payments.*'),
                                        'text-[#596273]' => !request()->routeIs('my-payments.*'),
                                    ])
                                        @if (request()->routeIs('my-payments.*')) aria-current="page" @endif>
                                        <x-icon name="wallet" class="h-4 w-4" />
                                        My Payments
                                    </a>

                                </div>

                            </div>

                        @endauth

                    </div>


                    {{-- MOBILE LANGUAGE AND AUTHENTICATION --}}

                    <div class="mt-4 border-t border-[#E7DECD] pt-4">

                        {{-- MOBILE LANGUAGE --}}

                        <div class="mb-4 flex items-center gap-3 px-3">
                            @if ($showFarmerNotifications)
                                <a href="{{ route('farmer.notifications.index') }}"
                                    aria-label="Notifications{{ $unreadFarmerNotificationCount > 0 ? ', ' . $unreadFarmerNotificationCount . ' unread' : '' }}"
                                    title="Notifications" @class([
                                        'relative flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition hover:bg-[#EEE6D8] hover:text-[#A47C2D]',
                                        'bg-[#EEE6D8] text-[#A47C2D]' => request()->routeIs(
                                            'farmer.notifications.*'),
                                        'text-[#596273]' => !request()->routeIs('farmer.notifications.*'),
                                    ])>
                                    <span class="relative inline-flex">
                                        <x-icon name="bell" class="h-4 w-4" />
                                        @if ($unreadFarmerNotificationCount > 0)
                                            <span
                                                class="absolute -right-1 -top-1 z-10 flex h-3 min-w-3 items-center justify-center rounded-full bg-red-600 px-0.5 text-[8px] font-bold leading-none text-white">
                                                {{ $unreadFarmerNotificationCount > 99 ? '99+' : $unreadFarmerNotificationCount }}
                                            </span>
                                        @endif
                                    </span>
                                </a>
                            @endif

                            <span class="text-sm font-medium text-[#596273]">
                                Language:
                            </span>

                            <a href="{{ request()->fullUrlWithQuery(['locale' => 'en']) }}"
                                class="text-sm font-medium {{ app()->getLocale() === 'en' ? 'text-[#A47C2D] font-bold' : 'text-[#596273]' }}">
                                English
                            </a>

                            <span class="text-[#B8AA91]">|</span>

                            <a href="{{ request()->fullUrlWithQuery(['locale' => 'my']) }}"
                                class="text-sm font-medium {{ app()->getLocale() === 'my' ? 'text-[#A47C2D] font-bold' : 'text-[#596273]' }}">
                                မြန်မာ
                            </a>

                        </div>


                        {{-- MOBILE AUTHENTICATION --}}

                        @guest

                            <div class="flex gap-3">

                                <a href="{{ route('login') }}"
                                    class="flex-1 rounded-lg border border-[#C49A45] px-4 py-2.5 text-center text-sm font-semibold text-[#A47C2D]">
                                    Login
                                </a>

                                <a href="{{ route('register') }}"
                                    class="flex-1 rounded-lg bg-[#C49A45] px-4 py-2.5 text-center text-sm font-semibold text-white">
                                    Register
                                </a>

                            </div>
                        @else
                            <div class="flex flex-col gap-1">

                                <div class="mb-2 border-b border-[#E7DECD] px-3 pb-3">

                                    <p class="text-sm font-semibold text-[#344054]">
                                        {{ auth()->user()->name }}
                                    </p>

                                    <p class="text-xs text-[#8A8F98]">
                                        {{ auth()->user()->email }}
                                    </p>

                                </div>

                                <a href="{{ route('profile.edit') }}"
                                    class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-[#596273] hover:bg-[#EEE6D8]">
                                    <x-icon name="user-round" class="h-4 w-4" />
                                    My Profile
                                </a>

                                @if ($activeRoleName !== 'farmer')
                                    <a href="#"
                                        class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-[#596273] hover:bg-[#EEE6D8]">
                                        <x-icon name="layout-dashboard" class="h-4 w-4" />
                                        My Dashboard
                                    </a>
                                @endif

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf

                                    <button type="submit"
                                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50">
                                        <x-icon name="log-out" class="h-4 w-4" />
                                        Logout
                                    </button>
                                </form>

                            </div>

                        @endguest

                    </div>

                </div>

            </nav>

        </header>


        {{-- ================= MAIN CONTENT ================= --}}

        <main class="flex-1">

            @if (session('success'))
                <div role="status" class="mx-auto mt-5 max-w-7xl px-4 sm:px-6 lg:px-8">

                    <p class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                        {{ session('success') }}
                    </p>

                </div>
            @endif


            @if (session('status') === 'profile-updated')
                <div role="status" class="mx-auto mt-5 max-w-7xl px-4 sm:px-6 lg:px-8">

                    <p class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                        Your profile was updated.
                    </p>

                </div>
            @endif

            @yield('content')

        </main>


        {{-- ================= FOOTER ================= --}}

        <footer class="bg-[#263443] text-white">

            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">

                <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">

                    {{-- BRAND --}}

                    <div>

                        <div class="flex items-center gap-2">

                            <span class="text-lg font-bold tracking-widest">
                                CANEXUS
                            </span>

                        </div>

                        <p class="mt-4 max-w-xs text-sm leading-6 text-slate-300">
                            Connecting sugarcane farmers, factories, and transport teams through an integrated
                            procurement platform.
                        </p>

                    </div>


                    {{-- QUICK LINKS --}}

                    <div>

                        <h3 class="text-sm font-bold uppercase tracking-wider text-[#E3C77C]">
                            Quick Links
                        </h3>

                        <ul class="mt-4 space-y-3 text-sm text-slate-300">

                            <li>
                                <a href="{{ route('home') }}" class="transition hover:text-white">
                                    Home
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('home') }}#factories" class="transition hover:text-white">
                                    Factories
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('home') }}#market-price" class="transition hover:text-white">
                                    Market Price
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('home') }}#knowledge" class="transition hover:text-white">
                                    Knowledge
                                </a>
                            </li>

                        </ul>

                    </div>


                    {{-- INFORMATION --}}

                    <div>

                        <h3 class="text-sm font-bold uppercase tracking-wider text-[#E3C77C]">
                            Information
                        </h3>

                        <ul class="mt-4 space-y-3 text-sm text-slate-300">

                            <li>
                                <a href="{{ route('home') }}#about" class="transition hover:text-white">
                                    About Canexus
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('home') }}#contact" class="transition hover:text-white">
                                    Contact Us
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('login') }}" class="transition hover:text-white">
                                    Login
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('register') }}" class="transition hover:text-white">
                                    Register
                                </a>
                            </li>

                        </ul>

                    </div>


                    {{-- CONTACT --}}

                    <div>

                        <h3 class="text-sm font-bold uppercase tracking-wider text-[#E3C77C]">
                            Contact
                        </h3>

                        <p class="mt-4 text-sm leading-6 text-slate-300">
                            Have questions about Canexus? Visit our contact section to get in touch.
                        </p>

                        <a href="{{ route('home') }}#contact"
                            class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#E3C77C] hover:text-white">
                            Contact Us

                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>

                    </div>

                </div>


                {{-- COPYRIGHT --}}

                <div
                    class="mt-10 flex flex-col gap-3 border-t border-slate-600 pt-6 text-xs text-slate-400 sm:flex-row sm:items-center sm:justify-between">

                    <p>
                        © {{ now()->year }} Canexus. All rights reserved.
                    </p>

                    <p>
                        Integrated Sugarcane Procurement and Supply Chain Management System
                    </p>

                </div>

            </div>

        </footer>

    </div>

    @stack('scripts')

</body>

</html>
