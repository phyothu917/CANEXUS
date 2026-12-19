<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', !empty($googleRegistration) ? 'Complete Google Registration' : (($authMode ?? 'register') === 'login' ? 'Sign In' : 'Create Account')) - {{ config('app.name', 'CANEXUS') }}</title>

    <script>
        (() => {
            const dark = localStorage.getItem('theme') === 'dark';
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', dark);
        })();
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=comme:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" type="image/png" href="{{ asset('images/canexus-favicon.png') }}?v=2">

    <style>
        [x-cloak] {
            display: none !important;
        }

        .auth-slide-enter-start {
            transform: translateX(var(--auth-enter-offset, 1.5rem));
        }

        .auth-slide-leave-end {
            transform: translateX(var(--auth-leave-offset, -1.5rem));
        }

        @media (prefers-reduced-motion: reduce) {
            .registration-glass,
            .registration-glass * {
                transition-duration: 0.01ms !important;
            }
        }

        body {
            font-family: 'Comme', sans-serif;
        }

        .registration-background {
            background-image: url('{{ asset('images/register-sugarcane-factory.png') }}');
            background-position: center;
            background-size: cover;
        }

        .registration-brand-logo {
            filter: brightness(0) invert(1) drop-shadow(0 1px 4px rgb(0 0 0 / 70%));
        }

        .registration-glass {
            background: rgb(248 243 233 / 68%);
            border: 1px solid rgb(255 255 255 / 40%);
            box-shadow: 0 24px 70px rgb(0 0 0 / 24%);
            backdrop-filter: blur(12px);
        }

        .auth-label,
        .auth-copy {
            color: #4a463d;
        }

        .auth-control {
            color: #382f20;
            background: rgba(255, 255, 255, 0.84);
            border-color: #d9d2c2;
        }

        html[data-theme="dark"] .registration-glass {
            background: rgb(20 27 20 / 72%);
            border-color: rgb(255 255 255 / 20%);
        }

        html[data-theme="dark"] .registration-glass .auth-label,
        html[data-theme="dark"] .registration-glass .auth-copy,
        html[data-theme="dark"] .registration-glass .auth-heading {
            color: #f0eee7;
        }

        html[data-theme="dark"] .registration-glass .auth-control {
            background: rgb(18 25 19 / 90%);
            border-color: rgb(255 255 255 / 25%);
            color: #fff;
        }

        html[data-theme="dark"] .registration-glass .auth-utility {
            background: rgb(18 25 19 / 75%);
            border-color: rgb(255 255 255 / 25%);
        }

        html[data-theme="dark"] .registration-glass .auth-utility a,
        html[data-theme="dark"] .registration-glass .auth-utility span,
        html[data-theme="dark"] .registration-glass .auth-theme-toggle {
            color: #f0eee7;
        }

        html[data-theme="dark"] .registration-glass .auth-google {
            background: rgb(18 25 19 / 80%);
            border-color: rgb(255 255 255 / 25%);
            color: #f0eee7;
        }

        html[data-theme="dark"] .registration-glass .form-label,
        html[data-theme="dark"] .registration-glass .form-copy {
            color: #f0eee7;
        }

        html[data-theme="dark"] .registration-glass .form-control {
            background-color: rgb(18 25 19 / 90%);
            border-color: rgb(255 255 255 / 25%);
            color: #fff;
        }

        @media (min-width: 1024px) and (max-height: 800px) {
            .registration-glass {
                padding-top: 0.5rem;
                padding-bottom: 0.5rem;
            }

            .registration-glass .registration-form-content > :not([hidden]) ~ :not([hidden]) {
                margin-top: 0.25rem;
            }

            .registration-glass .registration-form-content > .registration-form-fields > :not([hidden]) ~ :not([hidden]) {
                margin-top: 0.25rem;
            }

            .registration-glass .registration-form-fields > .grid.transition-all {
                margin-top: 0.25rem;
                margin-bottom: 0.25rem;
            }

            .registration-glass > .form-copy {
                margin-top: 0.25rem;
            }
        }
    </style>
</head>

<body class="min-h-screen min-w-[320px] bg-[#182416] font-sans text-[#263421] antialiased">
    <div class="relative min-h-screen overflow-x-hidden lg:h-screen lg:overflow-hidden">
        <div class="registration-background absolute inset-0 scale-[1.02] blur-[2px]" aria-hidden="true"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-black/60 via-black/30 to-transparent backdrop-blur-[2px]"
            aria-hidden="true"></div>

        <div class="relative z-10 flex min-h-screen flex-col lg:h-full lg:min-h-0">
            <main class="grid flex-1 grid-cols-1 items-start gap-5 px-4 py-3 sm:px-7 sm:py-4 lg:grid-cols-[45%_55%] lg:items-stretch lg:gap-0 lg:px-10 lg:py-5">
                <aside class="relative flex flex-col pr-8 text-white lg:h-full">
                    <a href="{{ route('home') }}" class="inline-flex min-w-0 items-center gap-1.5 text-white">
                        <img src="{{ asset('images/canexus-favicon.png') }}" alt="CANEXUS logo"
                            class="registration-brand-logo h-14 w-14 shrink-0 object-contain sm:h-16 sm:w-16">
                        <span class="min-w-0">
                            <span class="block text-lg font-bold leading-tight tracking-wide sm:text-xl">CANEXUS</span>
                            <span class="hidden text-[8px] uppercase leading-tight tracking-[0.12em] text-white/85 sm:block">
                                Integrated Sugarcane Procurement
                            </span>
                        </span>
                    </a>
                    <div class="my-auto hidden max-w-xl drop-shadow-md lg:block">
                        <h1 class="font-serif text-4xl font-semibold leading-[1.15] xl:text-5xl">
                            Connect. Coordinate.
                            <span class="block text-[#E2B714]">Grow Together.</span>
                        </h1>
                        <p class="mt-5 max-w-lg text-sm leading-6 text-white/95 xl:text-base xl:leading-7">
                            A unified digital platform connecting farmers, factories, and transport networks for
                            transparent, organized sugarcane supply chains.
                        </p>
                    </div>
                    <p class="absolute bottom-5 left-0 hidden text-[10px] tracking-wide text-white/75 lg:block">
                        CANEXUS · Myanmar Sugarcane Network
                    </p>
                </aside>

                <section class="flex w-full items-center justify-center lg:pl-5">
                    <div class="registration-glass relative w-full max-w-[460px] overflow-hidden rounded-2xl p-5 transition-all duration-[350ms] ease-in-out sm:p-6"
                        @if (empty($googleRegistration))
                            x-data="{
                                mode: @js($authMode ?? 'register'),
                                loginPath: @js(route('login', absolute: false)),
                                registerPath: @js(route('register', absolute: false)),
                                appName: @js(config('app.name', 'CANEXUS')),
                                updateTitle() {
                                    document.title = (this.mode === 'login' ? 'Sign In' : 'Create Account') + ' - ' + this.appName;
                                },
                                switchMode(nextMode) {
                                    if (nextMode === this.mode) return;
                                    this.mode = nextMode;
                                    window.history.pushState({}, '', nextMode === 'login' ? this.loginPath : this.registerPath);
                                    this.updateTitle();
                                    this.focusMode();
                                },
                                focusMode() {
                                    this.$nextTick(() => {
                                        const panel = this.$el.querySelector('[data-auth-panel=' + this.mode + ']');
                                        const field = panel ? panel.querySelector('[data-auth-focus]') : null;
                                        if (field) field.focus({ preventScroll: true });
                                    });
                                },
                                init() {
                                    window.addEventListener('popstate', () => {
                                        this.mode = window.location.pathname === this.registerPath ? 'register' : 'login';
                                        this.updateTitle();
                                        this.focusMode();
                                    });
                                    this.focusMode();
                                }
                            }"
                        @endif>
                        <div class="mb-3 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                            <div class="min-w-0 text-left">
                                @if (!empty($googleRegistration))
                                    <h2 class="font-serif text-2xl font-semibold text-[#382f20]">Choose your account type</h2>
                                    <p class="form-copy mt-1 text-xs text-[#625d51]">
                                        Select how you would like to use the CANEXUS platform.
                                    </p>
                                @else
                                    <p x-show="mode === 'login'" class="form-copy text-[10px] font-semibold uppercase tracking-[0.16em] text-[#8C6823]">
                                        Welcome Back
                                    </p>
                                    <h2 class="auth-heading font-serif text-2xl font-semibold text-[#382f20] sm:text-[27px]"
                                        x-text="mode === 'login' ? 'Sign in' : 'Create your account'">
                                        {{ ($authMode ?? 'register') === 'login' ? 'Sign in' : 'Create your account' }}
                                    </h2>
                                    <p class="form-copy mt-0.5 text-[11px] text-[#625d51]"
                                        x-text="mode === 'login' ? 'Enter your credentials to access your CANEXUS workspace.' : 'Join the network and connect with sugarcane procurement operations.'">
                                        {{ ($authMode ?? 'register') === 'login' ? 'Enter your credentials to access your CANEXUS workspace.' : 'Join the network and connect with sugarcane procurement operations.' }}
                                    </p>
                                @endif
                            </div>

                            <nav aria-label="Language and display settings"
                                class="flex shrink-0 items-center gap-2 self-end sm:self-auto">
                                <div class="auth-utility flex items-center gap-0.5 rounded-md border border-[#d9d2c2] bg-white/80 p-1 text-[10px] shadow-sm backdrop-blur sm:text-xs">
                                    <a href="{{ request()->fullUrlWithQuery(['locale' => 'en']) }}"
                                        @if (empty($googleRegistration))
                                            :href="(mode === 'register' ? registerPath : loginPath) + '?locale=en'"
                                        @endif
                                        @class([
                                            'rounded-sm px-2 py-1 font-semibold transition',
                                            'bg-white text-[#4c442f] shadow-sm' => app()->getLocale() !== 'my',
                                            'text-[#4c442f]/70 hover:bg-white/60' => app()->getLocale() === 'my',
                                        ])>EN</a>
                                    <span class="text-[#756c5b]/60" aria-hidden="true">|</span>
                                    <a href="{{ request()->fullUrlWithQuery(['locale' => 'my']) }}"
                                        @if (empty($googleRegistration))
                                            :href="(mode === 'register' ? registerPath : loginPath) + '?locale=my'"
                                        @endif
                                        @class([
                                            'rounded-sm px-2 py-1 font-semibold transition',
                                            'bg-white text-[#4c442f] shadow-sm' => app()->getLocale() === 'my',
                                            'text-[#4c442f]/70 hover:bg-white/60' => app()->getLocale() !== 'my',
                                        ])>မြန်မာ</a>
                                </div>
                                {{-- @if (empty($googleRegistration))
                                    <button type="button"
                                        class="auth-theme-toggle flex h-9 w-9 items-center justify-center rounded-md border border-[#d9d2c2] bg-white/80 text-[#5B4A2A] shadow-sm transition hover:bg-white"
                                        x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
                                        @click="dark = !dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
                                        :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'">
                                        <x-icon name="sun" class="h-4 w-4" x-show="dark" />
                                        <x-icon name="moon" class="h-4 w-4" x-show="!dark" />
                                    </button>
                                @endif --}}
                            </nav>
                        </div>

                        @if (!empty($googleRegistration))
                            <div class="mx-auto w-full max-w-xl space-y-4">
                                <div class="rounded-md border border-[#e5dccb] bg-[#f8f3e9]/90 px-3 py-2 text-xs text-[#344054]">
                                    Please complete CANEXUS registration before signing in with Google.
                                </div>

                                <div class="rounded-md border border-[#e5dccb] bg-white/70 px-3 py-2">
                                    <p class="text-[11px] text-[#667085]">Google account</p>
                                    <p class="text-sm font-semibold text-[#344054]">{{ $googleUser['name'] ?? '' }}</p>
                                    <p class="text-xs text-[#667085]">{{ $googleUser['email'] ?? '' }}</p>
                                </div>

                                <form method="POST" action="{{ route('google.register.store') }}" class="space-y-3"
                                    x-data="{ selectedRole: @js(old('account_type', '')) }">
                                    @csrf
                                    @php
                                        $googleAccountTypes = [
                                            'user' => ['title' => 'Farmer', 'icon' => 'sprout'],
                                            'factory_account' => ['title' => 'Factory Account', 'icon' => 'factory'],
                                            'factory_manager' => ['title' => 'Factory Manager', 'icon' => 'building-2'],
                                            'warehouse' => ['title' => 'Warehouse Manager', 'icon' => 'warehouse'],
                                            'transport_leader' => ['title' => 'Transport Leader', 'icon' => 'truck'],
                                            'driver' => ['title' => 'Driver', 'icon' => 'car-front'],
                                        ];
                                    @endphp

                                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                        @foreach ($googleAccountTypes as $value => $accountType)
                                            <button type="button" @click="selectedRole = '{{ $value }}'"
                                                :aria-pressed="selectedRole === '{{ $value }}'"
                                                :class="selectedRole === '{{ $value }}' ? 'border-[#A47C2D] bg-[#A47C2D]/15 ring-1 ring-[#A47C2D]' : 'border-[#e5dccb] bg-white/70 hover:border-[#A47C2D]'"
                                                class="flex min-h-14 items-center gap-2 rounded-md border p-2 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#A47C2D]">
                                                <x-icon name="{{ $accountType['icon'] }}" class="h-4 w-4 shrink-0 text-[#A47C2D]" />
                                                <span class="text-[11px] font-semibold text-[#344054]">{{ $accountType['title'] }}</span>
                                            </button>
                                        @endforeach
                                    </div>

                                    <input type="hidden" name="account_type" :value="selectedRole">
                                    @error('account_type')
                                        <p class="text-xs text-red-600">{{ $message }}</p>
                                    @enderror

                                    <button type="submit" :disabled="!selectedRole"
                                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#A47C2D] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#8C6823] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#8C6823] disabled:cursor-not-allowed disabled:opacity-50">
                                        Continue with Google <x-icon name="arrow-right" class="h-4 w-4" />
                                    </button>
                                    <p class="text-center text-xs text-[#625d51]">
                                        Selected the wrong Google account?
                                        <a href="{{ route('login') }}" class="font-semibold text-[#8C6823] hover:underline">Back to Sign In</a>
                                    </p>
                                </form>
                            </div>
                        @else
                            <div class="auth-form-panels relative" x-ref="authPanels">
                                <div x-cloak x-show="mode === 'login'" data-auth-panel="login"
                                    :aria-hidden="mode !== 'login'" :inert="mode !== 'login'"
                                    :style="mode === 'register' ? '--auth-enter-offset: 1.5rem; --auth-leave-offset: -1.5rem' : '--auth-enter-offset: -1.5rem; --auth-leave-offset: 1.5rem'"
                                    x-transition:enter="transition ease-in-out duration-[350ms]"
                                    x-transition:enter-start="auth-slide-enter-start opacity-0"
                                    x-transition:enter-end="opacity-100 translate-x-0"
                                    x-transition:leave="transition ease-in-out duration-[250ms] absolute inset-0"
                                    x-transition:leave-start="opacity-100 translate-x-0"
                                    x-transition:leave-end="auth-slide-leave-end opacity-0">
                                    @include('auth.login')
                                </div>
                                <div x-cloak x-show="mode === 'register'" data-auth-panel="register"
                                    :aria-hidden="mode !== 'register'" :inert="mode !== 'register'"
                                    :style="mode === 'register' ? '--auth-enter-offset: 1.5rem; --auth-leave-offset: -1.5rem' : '--auth-enter-offset: -1.5rem; --auth-leave-offset: 1.5rem'"
                                    x-transition:enter="transition ease-in-out duration-[350ms]"
                                    x-transition:enter-start="auth-slide-enter-start opacity-0"
                                    x-transition:enter-end="opacity-100 translate-x-0"
                                    x-transition:leave="transition ease-in-out duration-[250ms] absolute inset-0"
                                    x-transition:leave-start="opacity-100 translate-x-0"
                                    x-transition:leave-end="auth-slide-leave-end opacity-0">
                            @php
                                $oldPhone = preg_replace('/\s+/', '', (string) old('phone', ''));
                                $legacyPhonePrefixes = ['+95', '+66', '+1', '+44'];
                                $oldPhonePrefix = collect($legacyPhonePrefixes)
                                    ->first(fn ($prefix) => str_starts_with($oldPhone, $prefix));
                                if (!$oldPhonePrefix && str_starts_with($oldPhone, '95')) {
                                    $oldPhonePrefix = '95';
                                }
                                $phoneNumber = $oldPhonePrefix
                                    ? substr($oldPhone, strlen($oldPhonePrefix))
                                    : $oldPhone;
                                if (str_starts_with($phoneNumber, '0')) {
                                    $phoneNumber = substr($phoneNumber, 1);
                                }
                            @endphp

                            <div class="registration-form-content space-y-3" x-data="{
                                accountType: @js(old('account_type', 'user')),
                                selectedFactory: @js(in_array(old('account_type', 'user'), ['factory_manager', 'warehouse', 'transport_leader'], true) ? (string) old('factory_id', '') : ''),
                                factorySearch: '',
                                selectedRegion: '',
                                phoneNumber: @js($phoneNumber),
                                factories: @js(($factories ?? collect())->values()),
                                get isFactory() {
                                    return this.accountType === 'factory_account';
                                },
                                get isStaff() {
                                    return ['factory_manager', 'warehouse', 'transport_leader'].includes(this.accountType);
                                },
                                get regions() {
                                    return [...new Set(this.factories.map(factory => factory.region).filter(Boolean))].sort();
                                },
                                get visibleFactories() {
                                    const search = this.factorySearch.trim().toLowerCase();
                                    return this.factories.filter(factory => {
                                        const searchable = [factory.name, factory.region, factory.township, factory.code]
                                            .filter(Boolean)
                                            .join(' ')
                                            .toLowerCase();
                                        return searchable.includes(search)
                                            && (!this.selectedRegion || factory.region === this.selectedRegion);
                                    });
                                },
                                get chosenFactory() {
                                    return this.factories.find(factory => factory.id === this.selectedFactory);
                                },
                                get phoneValue() {
                                    return '+95' + this.phoneNumber.replace(/\D/g, '');
                                },
                                selectAccountType(type) {
                                    this.accountType = type;
                                    if (!this.isStaff) this.selectedFactory = '';
                                },
                                scrollFactories(direction) {
                                    this.$refs.factoryCarousel.scrollBy({ left: direction * 240, behavior: 'smooth' });
                                }
                            }">
                                @if (session('status'))
                                    <div class="rounded-md border border-[#e5dccb] bg-white/70 px-3 py-2 text-xs text-[#344054]">
                                        {{ session('status') }}
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('register') }}" class="registration-form-fields space-y-2"
                                    data-recaptcha-action="register">
                                    @csrf

                                    <div class="space-y-1">
                                        <label class="form-label block text-[10px] font-semibold text-[#344054]">
                                            Account Type <span class="text-red-500">*</span>
                                        </label>

                                        <div class="flex flex-wrap gap-1.5 rounded-md border border-[#e6dfd0] bg-white/70 p-1.5"
                                            role="group" aria-label="Account type">
                                            <button type="button" @click="selectAccountType('user')"
                                                :aria-pressed="accountType === 'user'"
                                                :class="accountType === 'user' ? 'border-[#A47C2D] bg-[#A47C2D] text-white' : 'border-transparent text-[#514b3e] hover:bg-[#f5edda]'"
                                                class="flex min-h-8 flex-1 basis-[30%] items-center justify-center gap-1 whitespace-nowrap rounded-lg border px-2 py-1 text-[10px] font-semibold leading-tight transition">
                                                <x-icon name="sprout" class="h-3.5 w-3.5 shrink-0" />
                                                <span class="whitespace-nowrap">Farmer</span>
                                            </button>
                                            <button type="button" @click="selectAccountType('factory_account')"
                                                :aria-pressed="accountType === 'factory_account'"
                                                :class="accountType === 'factory_account' ? 'border-[#A47C2D] bg-[#A47C2D] text-white' : 'border-transparent text-[#514b3e] hover:bg-[#f5edda]'"
                                                class="flex min-h-8 flex-1 basis-[30%] items-center justify-center gap-1 whitespace-nowrap rounded-lg border px-2 py-1 text-[10px] font-semibold leading-tight transition">
                                                <x-icon name="factory" class="h-3.5 w-3.5 shrink-0" />
                                                <span class="whitespace-nowrap">Factory</span>
                                            </button>
                                            <button type="button" @click="selectAccountType('factory_manager')"
                                                :aria-pressed="accountType === 'factory_manager'"
                                                :class="accountType === 'factory_manager' ? 'border-[#A47C2D] bg-[#A47C2D] text-white' : 'border-transparent text-[#514b3e] hover:bg-[#f5edda]'"
                                                class="flex min-h-8 flex-1 basis-[30%] items-center justify-center gap-1 whitespace-nowrap rounded-lg border px-2 py-1 text-[10px] font-semibold leading-tight transition">
                                                <x-icon name="building-2" class="h-3.5 w-3.5 shrink-0" />
                                                <span class="whitespace-nowrap">Factory Manager</span>
                                            </button>
                                            <button type="button" @click="selectAccountType('transport_leader')"
                                                :aria-pressed="accountType === 'transport_leader'"
                                                :class="accountType === 'transport_leader' ? 'border-[#A47C2D] bg-[#A47C2D] text-white' : 'border-transparent text-[#514b3e] hover:bg-[#f5edda]'"
                                                class="flex min-h-8 flex-1 basis-[30%] items-center justify-center gap-1 whitespace-nowrap rounded-lg border px-2 py-1 text-[10px] font-semibold leading-tight transition">
                                                <x-icon name="truck" class="h-3.5 w-3.5 shrink-0" />
                                                <span class="whitespace-nowrap">Transport Leader</span>
                                            </button>
                                            <button type="button" @click="selectAccountType('warehouse')"
                                                :aria-pressed="accountType === 'warehouse'"
                                                :class="accountType === 'warehouse' ? 'border-[#A47C2D] bg-[#A47C2D] text-white' : 'border-transparent text-[#514b3e] hover:bg-[#f5edda]'"
                                                class="flex min-h-8 flex-1 basis-[30%] items-center justify-center gap-1 whitespace-nowrap rounded-lg border px-2 py-1 text-[10px] font-semibold leading-tight transition">
                                                <x-icon name="warehouse" class="h-3.5 w-3.5 shrink-0" />
                                                <span class="whitespace-nowrap">Warehouse Manager</span>
                                            </button>
                                        </div>

                                        <input type="hidden" name="role" :value="accountType">
                                        <input type="hidden" name="account_type" :value="accountType">
                                        @error('account_type')
                                            <p class="text-[10px] text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div :class="isStaff ? 'grid-rows-[1fr] opacity-100 translate-y-0 my-3' : 'grid-rows-[0fr] opacity-0 -translate-y-2 pointer-events-none my-0'"
                                        :inert="!isStaff" :aria-hidden="!isStaff"
                                        class="grid transition-all duration-300 ease-in-out">
                                        <div class="overflow-hidden">
                                            <div class="space-y-1 rounded-md border border-[#e2d6ba] bg-white/40 p-2">
                                                <div class="flex flex-wrap items-center justify-between gap-1">
                                                    <label class="form-label text-[10px] font-semibold text-[#344054]">
                                                        Select Factory <span class="text-red-500">*</span>
                                                    </label>
                                                    <div class="flex items-center gap-2">
                                                        <span class="text-[9px] text-[#6e6a5d]"
                                                            x-text="'Showing ' + visibleFactories.length + ' of ' + factories.length + ' factories'"></span>
                                                        <a href="{{ route('factories.index') }}" target="_blank" rel="noopener"
                                                            class="inline-flex items-center gap-1 text-[9px] font-semibold text-[#8C6823] hover:underline">
                                                            <x-icon name="map-pin" class="h-3 w-3" />
                                                            View Map
                                                        </a>
                                                    </div>
                                                </div>

                                                <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-[minmax(0,1fr)_auto]">
                                                    <div class="relative">
                                                        <x-icon name="search" class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-[#898577]" />
                                                        <input type="search" x-model.debounce.120ms="factorySearch"
                                                            aria-label="Search factory by name, region, or code"
                                                            placeholder="Search factory by name, region, or code..."
                                                            class="form-control w-full rounded-lg border border-[#d9d2c2] bg-white/90 py-1.5 pl-8 pr-2.5 text-[10px] text-[#344054] outline-none placeholder:text-[#8f8b80] focus:border-[#A47C2D] focus:ring-2 focus:ring-[#A47C2D]/20">
                                                    </div>
                                                    <div class="relative sm:min-w-[8rem]">
                                                        <select x-model="selectedRegion" aria-label="Filter by region"
                                                            class="form-control w-full appearance-none rounded-lg border border-[#d9d2c2] bg-white/90 py-1.5 pl-2 pr-8 text-[10px] text-[#344054] outline-none focus:border-[#A47C2D] focus:ring-2 focus:ring-[#A47C2D]/20">
                                                            <option value="">All Regions</option>
                                                            <template x-for="region in regions" :key="region">
                                                                <option :value="region" x-text="region"></option>
                                                            </template>
                                                        </select>
                                                    </div>
                                                </div>

                                                <div class="relative">
                                                    <button type="button" @click="scrollFactories(-1)"
                                                        aria-label="Scroll factories left"
                                                        class="absolute left-0 top-1/2 z-10 -translate-y-1/2 rounded-full border border-[#d9d2c2] bg-[#fffdf8]/95 p-1 text-[#655d4d] shadow-sm transition hover:bg-white">
                                                        <x-icon name="chevron-left" class="h-3.5 w-3.5" />
                                                    </button>
                                                    <div id="factory-carousel" x-ref="factoryCarousel"
                                                        role="radiogroup" aria-label="Select a factory"
                                                        class="flex snap-x gap-2 overflow-x-auto scroll-smooth px-5 pb-1">
                                                        <template x-for="factory in visibleFactories" :key="factory.id">
                                                            <button type="button" role="radio"
                                                                :aria-checked="selectedFactory === factory.id"
                                                                @click="selectedFactory = factory.id"
                                                                :class="selectedFactory === factory.id ? 'border-[#A47C2D] bg-[#fff5dd] ring-1 ring-[#A47C2D]' : 'border-[#ddd6c5] bg-white/80 hover:border-[#A47C2D]'"
                                                                class="relative w-48 shrink-0 snap-start rounded-xl border p-1.5 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#A47C2D]">
                                                                <span class="flex items-center justify-between gap-1">
                                                                    <x-icon name="factory" class="h-3.5 w-3.5 shrink-0 text-[#A47C2D]" />
                                                                    <span x-show="selectedFactory === factory.id"
                                                                        class="rounded-full bg-[#A47C2D] px-1.5 py-0.5 text-[8px] font-semibold text-white">
                                                                        ✓ Selected
                                                                    </span>
                                                                </span>
                                                                <span class="mt-1 block truncate text-[10px] font-semibold text-[#34372d]" x-text="factory.name"></span>
                                                                <span class="block truncate text-[8px] text-[#777466]"
                                                                    x-text="[factory.region, factory.township].filter(Boolean).join(' · ') || 'Location not listed'"></span>
                                                                <span class="mt-1 inline-block rounded-sm bg-[#f1eadb] px-1.5 py-0.5 text-[8px] font-medium text-[#716344]"
                                                                    x-text="factory.badge"></span>
                                                            </button>
                                                        </template>
                                                    </div>
                                                    <button type="button" @click="scrollFactories(1)"
                                                        aria-label="Scroll factories right"
                                                        class="absolute right-0 top-1/2 z-10 -translate-y-1/2 rounded-full border border-[#d9d2c2] bg-[#fffdf8]/95 p-1 text-[#655d4d] shadow-sm transition hover:bg-white">
                                                        <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                                                    </button>
                                                </div>

                                                <input type="hidden" name="factory_id" :value="selectedFactory"
                                                    :disabled="['user', 'factory_account'].includes(accountType)">
                                                <p x-cloak x-show="visibleFactories.length === 0"
                                                    class="px-1 text-[10px] text-[#625d51]">No factories match your search.</p>
                                                <p x-cloak x-show="chosenFactory"
                                                    class="text-[9px] leading-4 text-[#63583f]"
                                                    x-text="chosenFactory ? '✓ Your registration request will be routed directly to ' + chosenFactory.name + ' factory management.' : ''"></p>
                                                @if (($factories ?? collect())->isEmpty())
                                                    <p class="text-[10px] text-amber-800">There are no active factories available for staff registration.</p>
                                                @endif
                                                @error('factory_id')
                                                    <p class="text-[10px] text-red-600">{{ $message }}</p>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="space-y-1">
                                        <label for="register-name" class="form-label block text-[10px] font-semibold text-[#344054]">
                                            <span x-text="isFactory ? 'Factory Name' : 'Full Name'"></span>
                                            <span class="text-red-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <x-icon name="user-round" class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-[#898577]" />
                                            <input id="register-name" data-auth-focus type="text" name="name"
                                                value="{{ old('name') }}" required autocomplete="name"
                                                :placeholder="isFactory ? 'Enter your factory name' : 'Enter your full name'"
                                                class="form-control w-full rounded-lg border border-[#d9d2c2] bg-white/90 py-1.5 pl-8 pr-2.5 text-[10px] text-[#344054] outline-none placeholder:text-[#8f8b80] focus:border-[#A47C2D] focus:ring-2 focus:ring-[#A47C2D]/20">
                                        </div>
                                        @error('name')
                                            <p class="text-[10px] text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                        <div class="space-y-1">
                                            <label for="register-email" class="form-label block text-[10px] font-semibold text-[#344054]">
                                                Email Address <span class="text-red-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <x-icon name="mail" class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-[#898577]" />
                                                <input id="register-email" type="email" name="email" value="{{ old('email') }}" required
                                                    autocomplete="username" placeholder="Enter your email address"
                                                    class="form-control w-full rounded-lg border border-[#d9d2c2] bg-white/90 py-1.5 pl-8 pr-2.5 text-[10px] text-[#344054] outline-none placeholder:text-[#8f8b80] focus:border-[#A47C2D] focus:ring-2 focus:ring-[#A47C2D]/20">
                                            </div>
                                            @error('email')
                                                <p class="text-[10px] text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div class="space-y-1">
                                            <label for="register-phone-local" class="form-label block text-[10px] font-semibold text-[#344054]">
                                                Phone Number <span class="text-red-500">*</span>
                                            </label>
                                            <div class="flex">
                                                <span aria-hidden="true"
                                                    class="inline-flex shrink-0 items-center rounded-l-lg border border-r-0 border-[#d9d2c2] bg-[#f7f3e9] px-2 text-[10px] text-[#344054]">+95</span>
                                                <input id="register-phone-local" type="tel" name="phone_local" x-model="phoneNumber"
                                                    required autocomplete="tel" inputmode="tel" placeholder="9 123 456 789"
                                                    class="form-control min-w-0 flex-1 rounded-r-lg border border-[#d9d2c2] bg-white/90 px-3 py-1.5 text-[10px] text-[#344054] outline-none placeholder:text-[#8f8b80] focus:border-[#A47C2D] focus:ring-2 focus:ring-[#A47C2D]/20">
                                            </div>
                                            <input type="hidden" name="phone" :value="phoneValue">
                                            @error('phone')
                                                <p class="text-[10px] text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                        <div class="space-y-1" x-data="{ showPassword: false }">
                                            <label for="register-password" class="form-label block text-[10px] font-semibold text-[#344054]">
                                                Password <span class="text-red-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <x-icon name="lock" class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-[#898577]" />
                                                <input id="register-password" :type="showPassword ? 'text' : 'password'" name="password" required
                                                    autocomplete="new-password" placeholder="Create a password"
                                                    class="form-control w-full rounded-lg border border-[#d9d2c2] bg-white/90 py-1.5 pl-8 pr-9 text-[10px] text-[#344054] outline-none placeholder:text-[#8f8b80] focus:border-[#A47C2D] focus:ring-2 focus:ring-[#A47C2D]/20">
                                                <button type="button" @click="showPassword = !showPassword"
                                                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                                    class="absolute inset-y-0 right-0 inline-flex items-center px-2.5 text-[#898577] hover:text-[#344054]">
                                                    <x-icon name="eye" class="h-3.5 w-3.5" x-show="!showPassword" />
                                                    <x-icon name="eye-off" class="h-3.5 w-3.5" x-show="showPassword" />
                                                </button>
                                            </div>
                                            @error('password')
                                                <p class="text-[10px] text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div class="space-y-1" x-data="{ showPassword: false }">
                                            <label for="register-password-confirmation" class="form-label block text-[10px] font-semibold text-[#344054]">
                                                Confirm Password <span class="text-red-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <x-icon name="lock" class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-[#898577]" />
                                                <input id="register-password-confirmation" :type="showPassword ? 'text' : 'password'"
                                                    name="password_confirmation" required autocomplete="new-password"
                                                    placeholder="Confirm your password"
                                                    class="form-control w-full rounded-lg border border-[#d9d2c2] bg-white/90 py-1.5 pl-8 pr-9 text-[10px] text-[#344054] outline-none placeholder:text-[#8f8b80] focus:border-[#A47C2D] focus:ring-2 focus:ring-[#A47C2D]/20">
                                                <button type="button" @click="showPassword = !showPassword"
                                                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                                    class="absolute inset-y-0 right-0 inline-flex items-center px-2.5 text-[#898577] hover:text-[#344054]">
                                                    <x-icon name="eye" class="h-3.5 w-3.5" x-show="!showPassword" />
                                                    <x-icon name="eye-off" class="h-3.5 w-3.5" x-show="showPassword" />
                                                </button>
                                            </div>
                                            @error('password_confirmation')
                                                <p class="text-[10px] text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="space-y-1">
                                        <label class="form-copy flex items-start gap-2 text-[10px] leading-4 text-[#625d51]">
                                            <input type="checkbox" name="terms" value="1" required
                                                {{ old('terms') ? 'checked' : '' }}
                                                class="mt-0.5 h-3.5 w-3.5 shrink-0 rounded-sm border-[#c9bfae] accent-[#A47C2D] focus:ring-[#A47C2D]">
                                            <span>
                                                I agree to the
                                                <a href="#" class="font-semibold text-[#8C6823] hover:underline">Terms and Conditions</a>
                                                and
                                                <a href="#" class="font-semibold text-[#8C6823] hover:underline">Privacy Policy</a>.
                                            </span>
                                        </label>
                                        @error('terms')
                                            <p class="text-[10px] text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <input type="hidden" name="recaptcha_token" value="">
                                    @error('recaptcha_token')
                                        <p class="text-[10px] text-red-600">{{ $message }}</p>
                                    @enderror

                                    <button type="submit" :disabled="!accountType || (isStaff && !selectedFactory)"
                                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#A47C2D] px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-[#8C6823] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#8C6823] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                                        Create Account <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                                    </button>

                                    <p class="text-center text-[10px] text-[#625d51]">
                                        Already have an account?
                                        <a href="{{ route('login', absolute: false) }}" @click.prevent="switchMode('login')"
                                            class="font-semibold text-[#8C6823] hover:underline">Sign in</a>
                                    </p>
                                </form>
                            </div>
                            </div>
                        </div>
                        @endif

                        <p class="form-copy mt-3 text-center text-[9px] text-[#747064]">
                            Protected access · CANEXUS · Secure Network
                        </p>
                    </div>
                </section>
            </main>
        </div>
    </div>

    @if (config('services.recaptcha.site_key'))
        <script src="https://www.google.com/recaptcha/api.js?render={{ config('services.recaptcha.site_key') }}"></script>
        <script>
            document.addEventListener('submit', async function(event) {
                const form = event.target.closest('form[data-recaptcha-action]');
                if (!form) return;

                event.preventDefault();
                const button = form.querySelector('[type="submit"]');

                if (button) {
                    button.disabled = true;
                    button.setAttribute('aria-busy', 'true');
                }

                try {
                    const token = await grecaptcha.execute('{{ config('services.recaptcha.site_key') }}', {
                        action: form.dataset.recaptchaAction
                    });
                    const input = form.querySelector('[name="recaptcha_token"]');
                    if (input) input.value = token;
                    form.submit();
                } catch (error) {
                    if (button) {
                        button.disabled = false;
                        button.removeAttribute('aria-busy');
                    }

                    alert('Security verification could not start. Please try again.');
                }
            }, true);
        </script>
    @endif
</body>

</html>
