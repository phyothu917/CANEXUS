@php
    $setting = $data ?? null;
@endphp

<form method="POST"
    action="{{ $setting
        ? route('role.platform-settings.update', ['id' => $setting->id])
        : route('role.platform-settings.store') }}"
    class="surface-card space-y-5 p-5 sm:p-6">
    @csrf
    @if ($setting)
        @method('PUT')
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <label class="text-sm font-medium text-slate-700">
            Key
            <input type="text" name="key" value="{{ old('key', $setting?->key) }}"
                maxlength="100" required class="form-input mt-1 block w-full">
            @error('key')
                <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>
            @enderror
        </label>

        <label class="text-sm font-medium text-slate-700">
            Type
            <input type="text" name="type" value="{{ old('type', $setting?->type ?? 'string') }}"
                maxlength="30" required class="form-input mt-1 block w-full">
            <span class="mt-1 block text-xs font-normal text-slate-500">For example: string, boolean, or json.</span>
            @error('type')
                <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>
            @enderror
        </label>

        <label class="text-sm font-medium text-slate-700 sm:col-span-2">
            Value
            <textarea name="value" rows="4" class="form-input mt-1 block w-full">{{ old('value', $setting?->value) }}</textarea>
            @error('value')
                <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>
            @enderror
        </label>

        <label class="text-sm font-medium text-slate-700">
            Group
            <input type="text" name="setting_group"
                value="{{ old('setting_group', $setting?->setting_group ?? 'general') }}"
                maxlength="50" required class="form-input mt-1 block w-full">
            @error('setting_group')
                <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>
            @enderror
        </label>

        <label class="text-sm font-medium text-slate-700">
            Description
            <textarea name="description" rows="2" maxlength="2000"
                class="form-input mt-1 block w-full">{{ old('description', $setting?->description) }}</textarea>
            @error('description')
                <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>
            @enderror
        </label>
    </div>

    <div>
        <input type="hidden" name="is_public" value="0">
        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_public" value="1"
                @checked((bool) old('is_public', $setting?->is_public ?? false))
                class="rounded border-slate-300 text-amber-600 focus:ring-amber-500">
            Mark as public
        </label>
        <p class="mt-1 text-xs text-slate-500">
            This only labels the setting as public; it does not expose it through a public endpoint.
        </p>
        @error('is_public')
            <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>
        @enderror
    </div>

    <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4">
        <button type="submit" class="btn-primary">{{ $setting ? 'Save changes' : 'Create setting' }}</button>
        <a href="{{ route('role.platform-settings.index') }}" class="btn-secondary">Cancel</a>
    </div>
</form>
