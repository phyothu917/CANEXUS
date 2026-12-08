@extends('layouts.guest')

@section('title', 'Sign In')
@section('description', 'Sign in to your CANEXUS account.')

@section('content')

    <div class="mx-auto w-full max-w-[38rem] space-y-5">

        {{-- Page Heading --}}
        <div class="space-y-1">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-[#B18A3D]">
                Welcome Back
            </p>

            <h2 class="text-2xl font-semibold tracking-tight text-[#344054]">
                Sign in to your account
            </h2>

            <p class="text-xs text-[#667085]">
                Enter your credentials to access your CANEXUS workspace.
            </p>
        </div>

        {{-- Session Status --}}
        <x-auth-session-status class="mb-4" :status="session('status')" />

        {{-- OAuth Error --}}
        @if ($errors->has('oauth'))
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-3 text-xs text-red-700">
                {{ $errors->first('oauth') }}
            </div>
        @endif

        {{-- Login Form --}}
        <form method="POST" action="{{ route('login', absolute: false) }}" class="space-y-4" data-recaptcha-action="login">

            @csrf

            <input type="hidden" name="recaptcha_token" value="">

            {{-- Email --}}
            <div class="space-y-1.5">
                <label for="email" class="block text-xs font-semibold text-[#344054]">
                    Email Address <span class="text-red-500">*</span>
                </label>

                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                    autocomplete="username" placeholder="Enter your email address"
                    class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-3.5 py-2.5 text-sm text-[#344054] outline-none transition placeholder:text-[#A0A6B0] focus:border-[#C49A45] focus:ring-2 focus:ring-[#C49A45]/20">

                @error('email')
                    <p class="text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Password --}}
            <div class="space-y-1.5" x-data="{ showPassword: false }">

                <div class="flex items-center justify-between">
                    <label for="password" class="block text-xs font-semibold text-[#344054]">
                        Password <span class="text-red-500">*</span>
                    </label>

                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}"
                            class="text-xs font-semibold text-[#9B7835] transition hover:text-[#76591F]">
                            Forgot password?
                        </a>
                    @endif
                </div>

                <div class="relative">
                    <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required
                        autocomplete="current-password" placeholder="Enter your password"
                        class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-3.5 py-2.5 pr-11 text-sm text-[#344054] outline-none transition placeholder:text-[#A0A6B0] focus:border-[#C49A45] focus:ring-2 focus:ring-[#C49A45]/20">

                    <button type="button" @click="showPassword = !showPassword"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-[#98A2B3] transition hover:text-[#344054]"
                        :aria-label="showPassword ? 'Hide password' : 'Show password'">

                        <x-icon name="eye" class="h-4 w-4" x-show="!showPassword" />
                        <x-icon name="eye-off" class="h-4 w-4" x-show="showPassword" />

                    </button>
                </div>

                @error('password')
                    <p class="text-xs text-red-600">{{ $message }}</p>
                @enderror

            </div>

            {{-- Remember Me --}}
            <div>
                <label for="remember_me" class="flex cursor-pointer items-center gap-2.5 text-xs text-[#667085]">

                    <input id="remember_me" type="checkbox" name="remember" value="1"
                        class="h-4 w-4 rounded border-[#C9BFAE] accent-[#C49A45] focus:ring-[#C49A45]">

                    <span>Remember me</span>
                </label>
            </div>

            {{-- reCAPTCHA Error --}}
            @error('recaptcha_token')
                <p class="text-xs text-red-600">{{ $message }}</p>
            @enderror

            {{-- Submit Button --}}
            <button type="submit"
                class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#C49A45] px-5 py-3 text-sm font-semibold text-[#344054] shadow-sm transition duration-200 hover:bg-[#B48B3D] focus:outline-none focus:ring-2 focus:ring-[#C49A45] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">

                Sign In

                <x-icon name="arrow-right" class="h-4 w-4" />
            </button>

        </form>

        {{-- Social Login Divider --}}
        <div class="flex items-center gap-3">
            <span class="h-px flex-1 bg-[#E5DCCB]"></span>

            <span class="text-[10px] font-semibold uppercase tracking-[0.15em] text-[#98A2B3]">
                Or continue with
            </span>

            <span class="h-px flex-1 bg-[#E5DCCB]"></span>
        </div>

        {{-- Google Login --}}
        <div>
            <a href="{{ route('google') }}"
                class="flex min-h-[2.75rem] w-full items-center justify-center gap-2 rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-3 text-sm font-medium text-[#344054] transition hover:border-[#C49A45] hover:bg-[#F4EBDD]">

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
        </div>

        {{-- Registration Link --}}
        @if (Route::has('register'))
            <p class="border-t border-[#E5DCCB] pt-5 text-center text-xs text-[#667085]">
                Don't have an account?

                <a href="{{ route('register') }}" class="font-semibold text-[#9B7835] transition hover:text-[#76591F]">
                    Create an account
                </a>
            </p>
        @endif

    </div>

@endsection
