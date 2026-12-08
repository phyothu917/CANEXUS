<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'CANEXUS') }} - Account</title>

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
</head>

<body class="min-h-screen bg-[#F8F3E9] font-sans text-[#344054] antialiased">

    {{-- Theme Toggle --}}
    <div class="fixed right-5 top-5 z-50 flex items-center gap-2">
        <a href="{{ request()->fullUrlWithQuery(['locale' => 'en']) }}"
            class="rounded-md px-2 py-1 text-xs font-semibold text-[#344054]">EN</a>
        <a href="{{ request()->fullUrlWithQuery(['locale' => 'my']) }}"
            class="rounded-md px-2 py-1 text-xs font-semibold text-[#344054]">မြန်မာ</a>
        <button type="button"
            class="flex h-10 w-10 items-center justify-center rounded-full border border-[#E9E0D1] bg-[#F8F3E9] text-[#344054] shadow-sm transition hover:bg-[#EFE6D7]"
            x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
            @click="dark = !dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
            :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'">
            <x-icon name="sun" class="h-5 w-5" x-show="dark" />
            <x-icon name="moon" class="h-5 w-5" x-show="!dark" />
        </button>
    </div>

    <main class="grid min-h-screen lg:grid-cols-[0.9fr_1.1fr]">

        {{-- Left Branding Panel --}}
        <section
            class="relative hidden min-h-screen overflow-hidden bg-[#344054] px-10 py-12 text-white lg:flex lg:flex-col lg:justify-between xl:px-16 xl:py-14">

            {{-- Decorative Circles --}}
            <div
                class="pointer-events-none absolute -right-40 -top-36 h-[32rem] w-[32rem] rounded-full border border-white/10">
            </div>
            <div
                class="pointer-events-none absolute -right-24 -top-20 h-[24rem] w-[24rem] rounded-full border border-[#C49A45]/30">
            </div>
            <div
                class="pointer-events-none absolute -bottom-40 -left-32 h-[28rem] w-[28rem] rounded-full border border-white/10">
            </div>

            {{-- Brand --}}
            <a href="{{ route('home') }}" class="relative z-10 inline-flex w-fit items-center gap-3">
                <span
                    class="flex h-11 w-11 items-center justify-center rounded-xl border border-[#C49A45]/40 bg-[#C49A45] text-[#344054]">
                    <x-icon name="layers" class="h-6 w-6" />
                </span>

                <span class="text-lg font-bold tracking-[0.12em]">
                    CANEXUS
                </span>
            </a>

            {{-- Introduction --}}
            <div class="relative z-10 max-w-xl py-12">

                <p class="mb-5 text-xs font-semibold uppercase tracking-[0.24em] text-[#E2C98F]">
                    Integrated Sugarcane Procurement
                </p>

                <h1 class="text-4xl font-semibold leading-tight tracking-tight xl:text-5xl">
                    Connect.
                    <span class="text-[#D8B76A]">Coordinate.</span>
                    <br>
                    Grow Together.
                </h1>

                <p class="mt-6 max-w-md text-base leading-8 text-[#D0D5DD]">
                    A connected platform bringing sugarcane farmers, factories, and transport teams together for a more
                    organized procurement and supply chain experience.
                </p>

                <div class="mt-9 flex items-center gap-3">
                    <span class="h-[2px] w-12 rounded-full bg-[#C49A45]"></span>
                    <span class="text-xs font-medium tracking-wide text-[#E2C98F]">
                        One platform, connected operations
                    </span>
                </div>
            </div>

            {{-- Footer --}}
            <div class="relative z-10 flex items-center justify-between gap-4 border-t border-white/10 pt-6">
                <p class="text-xs text-[#BFC6D1]">
                    Secure access to CANEXUS
                </p>

                <p class="text-xs font-medium tracking-wider text-[#D8B76A]">
                    CANEXUS
                </p>
            </div>
        </section>

        {{-- Right Form Panel --}}
        <section
            class="flex min-h-screen flex-col items-center justify-center bg-[#F8F3E9] px-5 py-12 sm:px-8 lg:px-12 xl:px-16">

            {{-- Mobile Brand --}}
            <a href="{{ route('home') }}" class="mb-8 inline-flex items-center gap-2.5 lg:hidden">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#344054] text-[#E2C98F]">
                    <x-icon name="layers" class="h-5 w-5" />
                </span>

                <span class="text-base font-bold tracking-[0.12em] text-[#344054]">
                    CANEXUS
                </span>
            </a>

            {{-- Form Content --}}
            <div class="w-full max-w-[38rem]">
                @yield('content')
            </div>

            {{-- Footer --}}
            <p class="mt-8 text-center text-xs text-[#98A2B3]">
                Protected access · CANEXUS
            </p>
        </section>
    </main>

    {{-- reCAPTCHA --}}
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

                    if (input) {
                        input.value = token;
                    }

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
