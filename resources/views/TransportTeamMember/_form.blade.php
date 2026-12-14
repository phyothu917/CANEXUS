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
        <label for="name" class="field-label">Driver name</label>
        <input id="name" name="name" type="text" maxlength="255"
            value="{{ old('name', $member?->name ?? $member?->factoryMembership?->user?->name) }}"
            class="form-input w-full" required>
        <x-input-error :messages="$errors->get('name')" />
    </div>

    <div class="space-y-1.5">
        <label for="phone" class="field-label">Phone number</label>
        <input id="phone" name="phone" type="tel" maxlength="20"
            value="{{ old('phone', $member?->phone ?? $member?->factoryMembership?->user?->phone) }}"
            class="form-input w-full" required>
        <x-input-error :messages="$errors->get('phone')" />
    </div>
</div>
