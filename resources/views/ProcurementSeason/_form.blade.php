@php
    $season = $season ?? null;
    $factoryId = auth()->user()->factory?->id
        ?? auth()->user()->factoryMemberships()
            ->where('status', \App\Models\FactoryMembership::STATUS_ACTIVE)
            ->latest()
            ->first()?->factory_id;
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <input type="hidden" name="factory_id"
        value="{{ old('factory_id', $season?->factory_id ?? $factoryId) }}">

    <div class="sm:col-span-2">
        <x-crud.field
            name="starting_date"
            label="Starting date"
            type="date"
            :value="old('starting_date', optional($season?->starting_date)->format('Y-m-d'))"
            is-required
        />
    </div>

    <div class="sm:col-span-2">
        <x-crud.field
            name="ending_date"
            label="Ending date"
            type="date"
            :value="old('ending_date', optional($season?->ending_date)->format('Y-m-d'))"
            is-required
        />
    </div>

    <div class="sm:col-span-2">
        <x-crud.field
            name="total_capacity_tons"
            label="Total seasonal capacity (tons)"
            type="number"
            :value="old('total_capacity_tons', $season?->total_capacity_tons)"
            placeholder="Enter total cane capacity"
            min="0"
            step="0.01"
        />
    </div>
</div>
