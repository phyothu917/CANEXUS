@php
    $area = $area ?? null;
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5">
        <label for="transport_team_id" class="field-label">Transport team</label>
        <select id="transport_team_id" name="transport_team_id" class="form-input w-full" required>
            <option value="">Select team</option>
            @foreach ($teams as $team)
                <option value="{{ $team->id }}" @selected(old('transport_team_id', $area?->transport_team_id) == $team->id)>
                    {{ $team->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('transport_team_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="township_id" class="field-label">Township</label>
        <select id="township_id" name="township_id" class="form-input w-full" required>
            <option value="">Select township</option>
            @foreach ($townships as $township)
                <option value="{{ $township->id }}" @selected(old('township_id', $area?->township_id) == $township->id)>
                    {{ $township->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('township_id')" />
    </div>

    @if ($area)
        <div class="space-y-1.5">
            <label for="status_id" class="field-label">Status</label>
            <select id="status_id" name="status_id" class="form-input w-full" required>
                <option value="">Select status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->id }}" @selected(old('status_id', $area->status_id) == $status->id)>
                        {{ $status->label }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('status_id')" />
        </div>
    @else
        <input type="hidden" name="status_id" value="{{ old('status_id', $activeStatus->id) }}">
    @endif

    <div class="sm:col-span-2">
        <x-crud.field name="notes" label="Notes" type="textarea" :value="old('notes', $area?->notes)" maxlength="2000" rows="3" />
    </div>
</div>
