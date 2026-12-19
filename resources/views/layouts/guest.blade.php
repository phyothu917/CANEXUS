<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Account') - {{ config('app.name', 'CANEXUS') }}</title>
    @hasSection('description')
        <meta name="description" content="@yield('description')">
    @endif

    <script>
        (function() {
            const dark = localStorage.getItem('theme') === 'dark';
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', dark);
        }());
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=comme:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="icon" type="image/png" href="{{ asset('images/canexus-favicon.png') }}?v=2">
    <style>
    body {
        font-family: 'Comme', sans-serif;
    }

    .auth-background {
        background-image: url('{{ asset('images/register-sugarcane-factory.png') }}');
        background-position: center;
        background-size: cover;
    }

    .auth-brand-logo {
        filter: brightness(0) invert(1) drop-shadow(0 1px 4px rgb(0 0 0 / 70%));
    }

    .auth-glass {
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

    html[data-theme='dark'] .auth-glass {
        background: rgb(20 27 20 / 72%);
        border-color: rgb(255 255 255 / 20%);
    }

    html[data-theme='dark'] .auth-label,
    html[data-theme='dark'] .auth-copy,
    html[data-theme='dark'] .auth-heading {
        color: #f0eee7;
    }

    html[data-theme='dark'] .auth-control {
        color: #f0eee7;
        background: rgb(18 25 19 / 90%);
        border-color: rgb(255 255 255 / 25%);
    }

    html[data-theme='dark'] .auth-glass .auth-utility {
        background: rgb(18 25 19 / 75%);
        border-color: rgb(255 255 255 / 25%);
    }

    html[data-theme='dark'] .auth-glass .auth-utility a,
    html[data-theme='dark'] .auth-glass .auth-utility span,
    html[data-theme='dark'] .auth-glass .auth-theme-toggle {
        color: #f0eee7;
    }

    html[data-theme='dark'] .auth-glass .auth-google {
        background: rgb(18 25 19 / 80%);
        border-color: rgb(255 255 255 / 25%);
        color: #f0eee7;
    }

    @media (max-height: 800px) and (min-width: 1024px) {
        .auth-shell {
            padding-top: 1rem;
            padding-bottom: 1rem;
        }

        .auth-glass {
            padding-top: 0.5rem;
            padding-bottom: 0.5rem;
        }
    }
    </style>
</head>

<body class="min-h-screen bg-[#182416] font-sans text-[#382F20] antialiased">
    <div class="relative min-h-screen overflow-x-hidden lg:h-screen lg:overflow-hidden">
        <div class="auth-background absolute inset-0 scale-[1.02] blur-[2px]" aria-hidden="true"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-black/60 via-black/30 to-transparent backdrop-blur-[2px]"
            aria-hidden="true"></div>

        <div class="relative z-10 flex min-h-screen flex-col lg:h-full lg:min-h-0">
            <main class="auth-shell grid flex-1 grid-cols-1 items-start gap-5 px-4 py-3 sm:px-7 sm:py-4 lg:grid-cols-[45%_55%] lg:items-stretch lg:gap-0 lg:px-10 lg:py-5">
                <aside class="relative flex flex-col pr-8 text-white lg:h-full">
                    <a href="{{ route('home') }}" class="inline-flex min-w-0 items-center gap-1.5 text-white">
                        <img src="{{ asset('images/canexus-favicon.png') }}" alt="CANEXUS"
                            class="auth-brand-logo h-14 w-14 shrink-0 object-contain sm:h-16 sm:w-16">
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
                    <div class="auth-glass w-full max-w-[34rem] rounded-2xl p-5 sm:p-6">
                        <div class="mb-3 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                            <div class="min-w-0 text-left">
                                @hasSection('panel-title')
                                    @yield('panel-title')
                                @endif
                            </div>

                            <nav aria-label="Language and appearance" class="flex shrink-0 items-center gap-2 self-end sm:self-auto">
                                <div class="auth-utility flex items-center gap-0.5 rounded-md border border-[#d9d2c2] bg-white/80 p-1 text-[10px] shadow-sm backdrop-blur sm:text-xs">
                                    <a href="{{ request()->fullUrlWithQuery(['locale' => 'en']) }}"
                                        @class([
                                            'rounded-sm px-2 py-1 font-semibold transition',
                                            'bg-white text-[#4c442f] shadow-sm' => app()->getLocale() !== 'my',
                                            'text-[#4c442f]/70 hover:bg-white/60' => app()->getLocale() === 'my',
                                        ])>EN</a>
                                    <span class="text-[#756c5b]/60" aria-hidden="true">|</span>
                                    <a href="{{ request()->fullUrlWithQuery(['locale' => 'my']) }}"
                                        @class([
                                            'rounded-sm px-2 py-1 font-semibold transition',
                                            'bg-white text-[#4c442f] shadow-sm' => app()->getLocale() === 'my',
                                            'text-[#4c442f]/70 hover:bg-white/60' => app()->getLocale() !== 'my',
                                        ])>မြန်မာ</a>
                                </div>
                                <button type="button"
                                    class="auth-theme-toggle flex h-9 w-9 items-center justify-center rounded-md border border-[#d9d2c2] bg-white/80 text-[#5B4A2A] shadow-sm transition hover:bg-white"
                                    x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
                                    @click="dark = !dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
                                    :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'">
                                    <x-icon name="sun" class="h-4 w-4" x-show="dark" />
                                    <x-icon name="moon" class="h-4 w-4" x-show="!dark" />
                                </button>
                            </nav>
                        </div>

                        @yield('content')

                        <p class="auth-copy mt-5 text-center text-[10px] tracking-wide">
                            Protected access · CANEXUS · Secure Network
                        </p>
                    </div>
                </section>
            </main>
        </div>
    </div>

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
