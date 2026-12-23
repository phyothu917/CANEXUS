@php
    $price = $price ?? null;
    $factoryId = auth()->user()->factory?->id
        ?? auth()->user()->factoryMemberships()
            ->where('status', \App\Models\FactoryMembership::STATUS_ACTIVE)
            ->latest()
            ->first()?->factory_id;

    $seasons = \App\Models\ProcurementSeason::query()
        ->where('factory_id', $factoryId)
        ->orderByDesc('starting_date')
        ->get();
@endphp

<input type="hidden" name="created_by" value="{{ auth()->id() }}">

<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2 space-y-1.5">
        <label for="procurement_season_id" class="field-label">Procurement Season</label>
        <select id="procurement_season_id" name="procurement_season_id" class="form-input w-full" required>
            <option value="">Select procurement season</option>
            @foreach ($seasons as $season)
                <option value="{{ $season->id }}"
                    @selected(old('procurement_season_id', $price?->procurement_season_id) == $season->id)>
                    Season #{{ $season->season_number }} · {{ $season->starting_date?->format('M d, Y') }} –
                    {{ $season->ending_date?->format('M d, Y') }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('procurement_season_id')" />
    </div>

    <x-crud.field
        name="price_per_ton"
        label="Price per ton"
        type="number"
        :value="old('price_per_ton', $price?->price_per_ton)"
        placeholder="Enter cane price"
        min="0"
        step="0.01"
        is-required
    />

    <x-crud.field
        name="effective_from"
        label="Effective from"
        type="datetime-local"
        :value="old('effective_from', $price?->effective_from?->format('Y-m-d\\TH:i'))"
        is-required
    />

    <div class="sm:col-span-2">
        <x-crud.field
            name="effective_until"
            label="Effective until"
            type="datetime-local"
            :value="old('effective_until', $price?->effective_until?->format('Y-m-d\\TH:i'))"
        />
    </div>
</div>
