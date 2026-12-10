
<section>
    <header class="mb-6">
        <h2 class="text-lg font-semibold text-slate-900">
            Personal Information
        </h2>

        <p class="mt-1 text-sm text-slate-500">
            Update your name, email address and phone number.
        </p>
    </header>

    <form
        id="send-verification"
        method="post"
        action="{{ route('verification.send') }}"
    >
        @csrf
    </form>

    <form
        method="POST"
        action="{{ ($roleDashboard ?? false)
            ? route('role.profile.update', ['roleSlug' => $roleSlugs[$activeRole->id]])
            : route('profile.update') }}"
        class="space-y-5"
    >
        @csrf
        @method('PATCH')

        {{-- Full name --}}
        <div>
            <label for="name" class="field-label">
                Full Name
            </label>

            <input
                id="name"
                name="name"
                type="text"
                class="input-control"
                value="{{ old('name', $user->name) }}"
                maxlength="255"
                autocomplete="name"
                required
                autofocus
            >

            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        {{-- Email --}}
        <div>
            <label for="email" class="field-label">
                Email Address
            </label>

            <input
                id="email"
                name="email"
                type="email"
                class="input-control"
                value="{{ old('email', $user->email) }}"
                maxlength="255"
                autocomplete="email"
                required
            >

            <x-input-error :messages="$errors->get('email')" class="mt-2" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3">
                    <p class="text-sm text-amber-800">
                        Your email address is not verified.
                    </p>

                    <button
                        form="send-verification"
                        class="mt-2 text-sm font-medium text-amber-900 underline hover:text-amber-700"
                    >
                        Resend verification email
                    </button>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 text-sm font-medium text-emerald-700">
                            A new verification link has been sent.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        {{-- Phone --}}
        <div>
            <label for="phone" class="field-label">
                Phone Number
            </label>

            <input
                id="phone"
                name="phone"
                type="tel"
                class="input-control"
                value="{{ old('phone', $user->phone) }}"
                maxlength="20"
                placeholder="+959123456789"
                autocomplete="tel"
                required
            >

            <p class="mt-1 text-xs text-slate-500">
                Include your country code when applicable.
            </p>

            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        {{-- Save --}}
        <div class="flex flex-wrap items-center gap-4 border-t border-[#E5DCCB] pt-5">
            <button type="submit" class="btn-primary">
                Save Changes
            </button>

            @if (session('status') === 'profile-updated')
                <span
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 3000)"
                    class="text-sm font-medium text-emerald-700"
                >
                    Changes saved successfully.
                </span>
            @endif
        </div>
    </form>
</section>
