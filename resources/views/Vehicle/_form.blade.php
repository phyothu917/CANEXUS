@php
    $vehicle = $vehicle ?? null;
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <input type="hidden" name="status_id" value="{{ old('status_id', $vehicle?->status_id ?? $activeStatus->id) }}">
    <input type="hidden" name="factory_id"
        value="{{ old('factory_id', $vehicle?->factory_id ?? $factoryIds->first()) }}">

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
