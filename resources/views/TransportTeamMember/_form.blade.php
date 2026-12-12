@php
    $member = $member ?? null;
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <input type="hidden" name="status_id" value="{{ old('status_id', $member?->status_id ?? $activeStatus->id) }}">

    <div class="space-y-1.5">
        <label for="transport_team_id" class="field-label">Transport team</label>
        <select id="transport_team_id" name="transport_team_id" class="form-input w-full" required>
            <option value="">Select team</option>
            @foreach ($teams as $team)
                <option value="{{ $team->id }}" @selected(old('transport_team_id', $member?->transport_team_id) == $team->id)>
                    {{ $team->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('transport_team_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="factory_membership_id" class="field-label">Driver</label>
        <select id="factory_membership_id" name="factory_membership_id" class="form-input w-full" required>
            <option value="">Select driver</option>
            @foreach ($memberships as $membership)
                <option value="{{ $membership->id }}" @selected(old('factory_membership_id', $member?->factory_membership_id) == $membership->id)>
                    {{ $membership->user?->name ?: $membership->user?->email }} — {{ $membership->factory?->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('factory_membership_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="vehicle_id" class="field-label">Vehicle (optional)</label>
        <select id="vehicle_id" name="vehicle_id" class="form-input w-full">
            <option value="">No vehicle assigned</option>
            @foreach ($vehicles as $vehicle)
                <option value="{{ $vehicle->id }}" @selected(old('vehicle_id', $member?->vehicle_id) == $vehicle->id)>
                    {{ $vehicle->registration_number }} — {{ $vehicle->factory?->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('vehicle_id')" />
    </div>

</div>
