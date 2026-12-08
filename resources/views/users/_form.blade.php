@csrf

@method('PUT')

<section class="surface-card p-5 sm:p-6">
    <h2 class="text-sm font-semibold text-slate-900">Account details</h2>
    <p class="mt-1 text-sm text-slate-500">
        Update the user's account information.
    </p>

    <div class="mt-5 grid gap-4 sm:grid-cols-2">
        <div>
            <label for="first_name" class="field-label">First name</label>
            <input id="first_name" name="first_name" type="text" value="{{ old('first_name', $user->first_name ?? '') }}"
                class="input-control" required autocomplete="given-name">
            <x-input-error :messages="$errors->get('first_name')" />
        </div>

        <div>
            <label for="middle_name" class="field-label">
                Middle name
                <span class="font-normal text-slate-400">Optional</span>
            </label>
            <input id="middle_name" name="middle_name" type="text"
                value="{{ old('middle_name', $user->middle_name ?? '') }}" class="input-control"
                autocomplete="additional-name">
            <x-input-error :messages="$errors->get('middle_name')" />
        </div>

        <div>
            <label for="last_name" class="field-label">Last name</label>
            <input id="last_name" name="last_name" type="text" value="{{ old('last_name', $user->last_name ?? '') }}"
                class="input-control" required autocomplete="family-name">
            <x-input-error :messages="$errors->get('last_name')" />
        </div>

        <div>
            <label for="email" class="field-label">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email ?? '') }}"
                class="input-control" required autocomplete="email">
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="sm:col-span-2">
            <label for="password" class="field-label">
                New password
                <span class="font-normal text-slate-400">
                    Leave blank to keep the current password
                </span>
            </label>
            <input id="password" name="password" type="password" class="input-control" autocomplete="new-password">
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="sm:col-span-2">
            <label for="password_confirmation" class="field-label">
                Confirm new password
            </label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="input-control"
                autocomplete="new-password">
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>
    </div>
</section>
