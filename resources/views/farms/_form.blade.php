@php
    $farm = $data ?? null;
    $address = $address ?? $farm?->addresses()->first() ?? new \App\Models\Address();
    $countries = $countries ?? \App\Models\Country::query()->orderBy('name')->get();
    $locationOptions = $locationOptions ?? [
        'region_id' => collect(),
        'township_id' => collect(),
        'ward_id' => collect(),
        'street_id' => collect(),
    ];
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-crud.field name="farm_name" label="Farm name" :value="old('farm_name', $farm?->farm_name)" placeholder="e.g. Hinthada Farm" maxlength="255"
            is-required />
    </div>

    <x-crud.field name="farm_size" label="Farm size" type="text" :value="old('farm_size', $farm?->farm_size)"
        placeholder="Enter farm size" inputmode="decimal" />

    <div class="space-y-1.5">
        <label for="farm_size_unit" class="field-label">Farm size unit</label>

        <select id="farm_size_unit" name="farm_size_unit" class="form-input w-full">
            <option value="">Select unit</option>
            <option value="acre" @selected(old('farm_size_unit', $farm?->farm_size_unit) === 'acre')>
                Acre
            </option>
            <option value="hectare" @selected(old('farm_size_unit', $farm?->farm_size_unit) === 'hectare')>
                Hectare
            </option>
        </select>

        <x-input-error :messages="$errors->get('farm_size_unit')" />
    </div>

    <x-crud.field name="cane_variety" label="Cane Variety" :value="old('cane_variety', $farm?->cane_variety)"
        placeholder="Enter cane variety" maxlength="255" is-required />

    <x-crud.field name="expected_yield" label="Expected Yield (Tons)" type="text"
        :value="old('expected_yield', $farm?->expected_yield)" placeholder="e.g. 280" is-required />

    <div class="sm:col-span-2">
        <x-crud.field name="description" label="Description" type="textarea" :value="old('description', $farm?->description)" maxlength="2000"
            rows="3" />
    </div>
</div>

<div class="space-y-3">
    <div>
        <h3 class="text-base font-semibold text-slate-800">Farm location</h3>
        <p class="mt-1 text-sm text-slate-500">
            Provide the location of your farm.
        </p>
    </div>

    @include('addresses._form', [
        'address' => $address,
        'countries' => $countries,
        'locationOptions' => $locationOptions,
        'addressRequired' => true,
    ])
</div>
