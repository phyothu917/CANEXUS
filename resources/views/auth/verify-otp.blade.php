@extends('layouts.guest')

@section('title', 'Verify Email')
@section('description', 'Verify your CANEXUS registration.')

@section('content')
    <div class="mx-auto w-full max-w-[38rem] space-y-5">

        <div class="space-y-1">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-[#B18A3D]">
                Email Verification
            </p>

            <h2 class="text-2xl font-semibold tracking-tight text-[#344054]">
                Verify your email
            </h2>

            <p class="text-sm text-[#667085]">
                Enter the six-digit code sent to
                <strong>{{ $email }}</strong>.
            </p>
        </div>

        @if (session('status'))
            <div class="rounded-lg bg-green-50 p-3 text-sm text-green-700">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('register.otp.verify') }}" class="space-y-4">
            @csrf

            <div class="space-y-1.5">
                <label for="otp" class="block text-xs font-semibold text-[#344054]">
                    Verification code
                </label>

                <input id="otp" name="otp" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}"
                    autocomplete="one-time-code" required autofocus
                    class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-3.5 py-3 text-center text-xl tracking-[0.4em] text-[#344054] outline-none focus:border-[#C49A45] focus:ring-2 focus:ring-[#C49A45]/20">

                @error('otp')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                class="w-full rounded-lg bg-[#C49A45] px-4 py-3 text-sm font-semibold text-white hover:bg-[#B18A3D]">
                Verify email
            </button>
        </form>

        <form method="POST" action="{{ route('register.otp.resend') }}">
            @csrf

            <button type="submit" class="w-full text-center text-sm font-medium text-[#B18A3D] hover:underline">
                Resend verification code
            </button>
        </form>

        <p class="text-center text-sm text-[#667085]">
            Already verified?
            <a href="{{ route('login') }}" class="font-medium text-[#B18A3D]">
                Sign in
            </a>
        </p>
    </div>
@endsection
