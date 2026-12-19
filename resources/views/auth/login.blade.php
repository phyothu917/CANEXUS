<div class="space-y-3">
    <x-auth-session-status class="mb-3" :status="session('status')" />

    @if ($errors->has('oauth'))
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50/90 px-3.5 py-3 text-xs text-red-700">
            {{ $errors->first('oauth') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login', absolute: false) }}" class="space-y-3.5"
        data-recaptcha-action="login">
        @csrf

        <input type="hidden" name="recaptcha_token" value="">

        <div class="space-y-1">
            <label for="login-email" class="auth-label block text-xs font-semibold">
                Email Address <span class="text-red-500">*</span>
            </label>

            <div class="relative">
                <x-icon name="mail" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#9A8B70]" />
                <input id="login-email" data-auth-focus type="email" name="email" value="{{ old('email') }}"
                    required autocomplete="username" placeholder="Enter your email address"
                    class="auth-control w-full rounded-lg border py-2.5 pl-10 pr-3.5 text-sm outline-none transition placeholder:text-[#A0A6B0] focus:border-[#A47C2D] focus:ring-2 focus:ring-[#A47C2D]/20">
            </div>

            @error('email')
                <p class="text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1" x-data="{ showPassword: false }">
            <div class="flex items-center justify-between">
                <label for="login-password" class="auth-label block text-xs font-semibold">
                    Password <span class="text-red-500">*</span>
                </label>

                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}"
                        class="text-xs font-semibold text-[#8C6823] transition hover:text-[#76591F]">
                        Forgot password?
                    </a>
                @endif
            </div>

            <div class="relative">
                <x-icon name="lock" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#9A8B70]" />
                <input id="login-password" :type="showPassword ? 'text' : 'password'" name="password" required
                    autocomplete="current-password" placeholder="Enter your password"
                    class="auth-control w-full rounded-lg border py-2.5 pl-10 pr-11 text-sm outline-none transition placeholder:text-[#A0A6B0] focus:border-[#A47C2D] focus:ring-2 focus:ring-[#A47C2D]/20">

                <button type="button" @click="showPassword = !showPassword"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-[#8A806F] transition hover:text-[#382F20]"
                    :aria-label="showPassword ? 'Hide password' : 'Show password'">
                    <x-icon name="eye" class="h-4 w-4" x-show="!showPassword" />
                    <x-icon name="eye-off" class="h-4 w-4" x-show="showPassword" />
                </button>
            </div>

            @error('password')
                <p class="text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <label for="remember_me" class="auth-copy flex cursor-pointer items-center gap-2.5 text-xs">
            <input id="remember_me" type="checkbox" name="remember" value="1"
                class="h-4 w-4 rounded border-[#C9BFAE] accent-[#A47C2D] focus:ring-[#A47C2D]">
            <span>Remember me</span>
        </label>

        @error('recaptcha_token')
            <p class="text-xs text-red-600">{{ $message }}</p>
        @enderror

        <button type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#A47C2D] px-5 py-3 text-sm font-semibold text-white shadow-sm transition duration-200 hover:bg-[#8C6823] focus:outline-none focus:ring-2 focus:ring-[#A47C2D] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
            Sign In
            <x-icon name="arrow-right" class="h-4 w-4" />
        </button>
    </form>

    <div class="flex items-center gap-3">
        <span class="h-px flex-1 bg-[#A47C2D]/25"></span>
        <span class="auth-copy text-[10px] font-semibold uppercase tracking-[0.15em]">Or continue with</span>
        <span class="h-px flex-1 bg-[#A47C2D]/25"></span>
    </div>

    <a href="{{ route('google') }}"
        class="auth-google flex min-h-[2.75rem] w-full items-center justify-center gap-2 rounded-lg border border-[#A47C2D]/30 bg-white/70 px-3 text-sm font-medium text-[#382F20] transition hover:border-[#A47C2D] hover:bg-white/90">
        <svg class="h-5 w-5 shrink-0" viewBox="0 0 48 48" aria-hidden="true">
            <path fill="#EA4335"
                d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z" />
            <path fill="#4285F4"
                d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.76 7.18l7.73 6C44.42 37.98 46.98 31.86 46.98 24.55Z" />
            <path fill="#FBBC05"
                d="M10.53 28.59a14.4 14.4 0 0 1 0-9.18l-7.98-6.19a24 24 0 0 0 0 21.56l7.98-6.19Z" />
            <path fill="#34A853"
                d="M24 48c6.48 0 11.93-2.13 15.91-5.8l-7.73-6c-2.14 1.45-4.88 2.3-8.18 2.3-6.26 0-11.57-4.22-13.46-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z" />
        </svg>
        <span>Continue with Google</span>
    </a>

    <p class="auth-copy border-t border-[#A47C2D]/20 pt-3 text-center text-xs">
        Don't have an account?
        <a href="{{ route('register', absolute: false) }}" @click.prevent="switchMode('register')"
            class="font-semibold text-[#8C6823] transition hover:text-[#76591F]">
            Create an account
        </a>
    </p>
</div>
