@csrf

@php
    $addressRequired = $addressRequired ?? true;
@endphp

@php
    // Find the township through the selected geographic location.
    $selectedTownship =
        $address->street?->ward?->township ??
        ($address->ward?->township ?? ($address->village?->township ?? $address->township));

    $selectedWard = $address->street?->ward ?? $address->ward;

    $selectedRegion = $selectedTownship?->region;
    $selectedCountry = $selectedRegion?->country;

    $selectedCountryId = old('country_id', $selectedCountry?->id);
    $selectedRegionId = old('region_id', $selectedRegion?->id);
    $selectedTownshipId = old('township_id', $selectedTownship?->id);
    $selectedWardId = old('ward_id', $selectedWard?->id);
    $selectedStreetId = old('street_id', $address->street_id);
    $selectedVillageId = old('village_id', $address->village_id);
@endphp

<div class="surface-card grid gap-4 p-5 sm:grid-cols-2 sm:p-6" x-data="addressForm()">

    {{-- Address line --}}
    <div class="sm:col-span-2">
        <label class="field-label" for="address_line">Address line</label>
        <input class="input-control" id="address_line" name="address_line"
            @if ($addressRequired) required @endif maxlength="255"
            value="{{ old('address_line', $address->address_line) }}">
        <x-input-error :messages="$errors->get('address_line')" />
    </div>

    {{-- Country --}}
    <div>
        <label class="field-label" for="country_id">Country</label>
        <select class="input-control" id="country_id" name="country_id"
            @if ($addressRequired) required @endif
            @change="load('regions', $event.target.value, 'region_id')">
            <option value="">Select country</option>

            @foreach ($countries as $country)
                <option value="{{ $country->id }}" @selected($selectedCountryId == $country->id)>
                    {{ $country->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('country_id')" />
    </div>

    {{-- Region --}}
    <div>
        <label class="field-label" for="region_id">Region / State</label>
        <select class="input-control" id="region_id" name="region_id" @if ($addressRequired) required @endif
            @change="load('townships', $event.target.value, 'township_id')">
            <option value="">Select region</option>

            @foreach ($locationOptions['region_id'] as $option)
                <option value="{{ $option->id }}" @selected($selectedRegionId == $option->id)>
                    {{ $option->name }}{{ $option->name_local ? ' (' . $option->name_local . ')' : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('region_id')" />
    </div>

    {{-- Township --}}
    <div>
        <label class="field-label" for="township_id">Township</label>
        <select class="input-control" id="township_id" name="township_id"
            @if ($addressRequired) required @endif @change="townshipChanged($event.target.value)">
            <option value="">Select township</option>

            @foreach ($locationOptions['township_id'] as $option)
                <option value="{{ $option->id }}" @selected($selectedTownshipId == $option->id)>
                    {{ $option->name }}{{ $option->name_local ? ' (' . $option->name_local . ')' : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('township_id')" />
    </div>

    {{-- Ward --}}
    <div>
        <label class="field-label" for="ward_id">Ward</label>
        <select class="input-control" id="ward_id" name="ward_id" @change="wardChanged($event.target.value)">
            <option value="">Select ward (optional)</option>

            @foreach ($locationOptions['ward_id'] as $option)
                <option value="{{ $option->id }}" @selected($selectedWardId == $option->id)>
                    {{ $option->name }}{{ $option->name_local ? ' (' . $option->name_local . ')' : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('ward_id')" />
    </div>

    {{-- Street --}}
    <div>
        <label class="field-label" for="street_id">Street</label>
        <select class="input-control" id="street_id" name="street_id">
            <option value="">Select street (optional)</option>

            @foreach ($locationOptions['street_id'] as $option)
                <option value="{{ $option->id }}" @selected($selectedStreetId == $option->id)>
                    {{ $option->name }}{{ $option->name_local ? ' (' . $option->name_local . ')' : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('street_id')" />
    </div>

    {{-- Village --}}
    <div>
        <label class="field-label" for="village_id">Village</label>
        <select class="input-control" id="village_id" name="village_id" @change="villageChanged($event.target.value)">
            <option value="">Select village (optional)</option>

            @foreach ($locationOptions['village_id'] as $option)
                <option value="{{ $option->id }}" @selected($selectedVillageId == $option->id)>
                    {{ $option->name }}{{ $option->name_local ? ' (' . $option->name_local . ')' : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('village_id')" />
    </div>

    {{-- Postal code --}}
    <div>
        <label class="field-label" for="postal_code">Postal code</label>
        <input class="input-control" id="postal_code" name="postal_code" maxlength="20"
            value="{{ old('postal_code', $address->postal_code) }}">
        <x-input-error :messages="$errors->get('postal_code')" />
    </div>

    {{-- Latitude --}}
    <div>
        <label class="field-label" for="latitude">Latitude (optional)</label>
        <input class="input-control" id="latitude" name="latitude" type="number" step="any" min="-90"
            max="90" value="{{ old('latitude', $address->latitude) }}">
        <x-input-error :messages="$errors->get('latitude')" />
    </div>

    {{-- Longitude --}}
    <div>
        <label class="field-label" for="longitude">Longitude (optional)</label>
        <input class="input-control" id="longitude" name="longitude" type="number" step="any" min="-180"
            max="180" value="{{ old('longitude', $address->longitude) }}">
        <x-input-error :messages="$errors->get('longitude')" />
    </div>

    <script>
        function addressForm() {
            const endpoints = {
                regions: id => `/address-locations/countries/${id}/regions`,
                townships: id => `/address-locations/regions/${id}/townships`,
                wards: id => `/address-locations/townships/${id}/wards`,
                streets: id => `/address-locations/wards/${id}/streets`,
                villages: id => `/address-locations/townships/${id}/villages`,
            };

            const placeholders = {
                region_id: 'Select region',
                township_id: 'Select township',
                ward_id: 'Select ward (optional)',
                street_id: 'Select street (optional)',
                village_id: 'Select village (optional)',
            };

            const children = {
                region_id: ['township_id', 'ward_id', 'street_id', 'village_id'],
                township_id: ['ward_id', 'street_id', 'village_id'],
                ward_id: ['street_id'],
            };

            return {
                clear(target) {
                    const select = document.getElementById(target);

                    if (!select) return;

                    select.innerHTML = '';

                    const option = document.createElement('option');
                    option.value = '';
                    option.textContent = placeholders[target] ?? 'Select';

                    select.appendChild(option);
                },

                clearChildren(target) {
                    (children[target] || []).forEach(id => this.clear(id));
                },

                async load(level, parent, target) {
                    const select = document.getElementById(target);

                    if (!select) return;

                    this.clear(target);
                    this.clearChildren(target);

                    if (!parent) return;

                    select.innerHTML = '<option value="">Loading...</option>';

                    try {
                        const response = await fetch(endpoints[level](parent), {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });

                        if (!response.ok) {
                            throw new Error('Unable to load locations');
                        }

                        const rows = await response.json();

                        this.clear(target);

                        rows.forEach(row => {
                            const option = document.createElement('option');

                            option.value = row.id;
                            option.textContent = row.name_local ?
                                `${row.name} (${row.name_local})` :
                                row.name;

                            select.appendChild(option);
                        });
                    } catch (error) {
                        this.clear(target);
                        console.error(error);
                    }
                },

                townshipChanged(value) {
                    this.clearChildren('township_id');

                    if (value) {
                        this.load('wards', value, 'ward_id');
                        this.load('villages', value, 'village_id');
                    }
                },

                wardChanged(value) {
                    this.clear('street_id');
                    this.clear('village_id');

                    if (value) {
                        this.load('streets', value, 'street_id');
                    }
                },

                villageChanged(value) {
                    if (value) {
                        this.clear('ward_id');
                        this.clear('street_id');
                    }
                },
            };
        }
    </script>

</div>
