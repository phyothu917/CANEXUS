@php
    $vehicle = $vehicle ?? null;
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <input type="hidden" name="status_id" value="{{ old('status_id', $vehicle?->status_id ?? $activeStatus->id) }}">

    <div class="space-y-1.5">
        <label for="factory_id" class="field-label">Factory</label>
        <select id="factory_id" name="factory_id" class="form-input w-full" required>
            <option value="">Select factory</option>
            @foreach ($factories as $factory)
                <option value="{{ $factory->id }}" @selected(old('factory_id', $vehicle?->factory_id ?? $factoryIds->first()) == $factory->id)>
                    {{ $factory->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('factory_id')" />
    </div>

    <div class="space-y-1.5">
        <x-crud.field
            name="registration_number"
            label="Registration number"
            :value="old('registration_number', $vehicle?->registration_number)"
            maxlength="255"
            required
        />
    </div>

    <div class="space-y-1.5">
        <x-crud.field name="vehicle_type" label="Vehicle type" :value="old('vehicle_type', $vehicle?->vehicle_type)" maxlength="255" required />
    </div>

    <div class="space-y-1.5">
        <x-crud.field
            name="capacity_tons"
            label="Capacity (tons)"
            type="number"
            :value="old('capacity_tons', $vehicle?->capacity_tons)"
            min="0"
            step="0.01"
            required
        />
    </div>

    <div class="sm:col-span-2">
        <x-crud.field name="description" label="Description" type="textarea" :value="old('description', $vehicle?->description)" maxlength="2000" rows="3" />
    </div>
</div>
