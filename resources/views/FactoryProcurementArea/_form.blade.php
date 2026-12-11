@php
    $area = $area ?? null;
    $factoryId = auth()->user()->factory?->id
        ?? auth()->user()->factoryMemberships()
            ->where('status', \App\Models\FactoryMembership::STATUS_ACTIVE)
            ->latest()
            ->first()?->factory_id;
@endphp

<input type="hidden" name="factory_id"
    value="{{ old('factory_id', $area?->factory_id ?? $factoryId) }}">

<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2 space-y-1.5">
        <label for="region_id" class="field-label">Region</label>
        <select id="region_id" name="region_id" class="form-input w-full" required>
            <option value="">Select region</option>
            @foreach (\App\Models\Region::query()->orderBy('name')->get(['id', 'name']) as $region)
                <option value="{{ $region->id }}"
                    @selected(old('region_id', $area?->region_id) == $region->id)>
                    {{ $region->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('region_id')" />
    </div>

    <div class="sm:col-span-2 space-y-1.5">
        <label for="is_active" class="field-label">Status</label>
        <select id="is_active" name="is_active" class="form-input w-full">
            <option value="1" @selected(old('is_active', $area?->is_active ? 1 : 0) == 1)>Active</option>
            <option value="0" @selected(old('is_active', $area?->is_active ? 1 : 1) == 0)>Inactive</option>
        </select>
        <x-input-error :messages="$errors->get('is_active')" />
    </div>

    <div class="sm:col-span-2">
        <x-crud.field
            name="notes"
            label="Notes"
            type="textarea"
            :value="old('notes', $area?->notes)"
            maxlength="2000"
            rows="3"
        />
    </div>
</div>
