@php
    $team = $team ?? null;
    $factoryId = old('factory_id', $factoryId ?? $team?->factory_id ?? $factoryIds->first());
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <input type="hidden" name="status_id" value="{{ old('status_id', $team?->status_id ?? $activeStatus->id) }}">

    <div class="space-y-1.5">
        <label for="factory_id" class="field-label">Factory</label>
        <select id="factory_id" name="factory_id" class="form-input w-full" required>
            <option value="">Select factory</option>
            @foreach ($factories as $factory)
                <option value="{{ $factory->id }}" @selected((string) $factoryId === (string) $factory->id)>
                    {{ $factory->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('factory_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="leader_membership_id" class="field-label">Team leader</label>
        <select id="leader_membership_id" name="leader_membership_id" class="form-input w-full" required>
            <option value="">Select team leader</option>
            @foreach ($leaders as $leader)
                <option value="{{ $leader->id }}" @selected(old('leader_membership_id', $team?->leader_membership_id) == $leader->id)>
                    {{ $leader->user?->name ?: $leader->user?->email }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('leader_membership_id')" />
    </div>

    <div class="space-y-1.5">
        <x-crud.field name="name" label="Team name" :value="old('name', $team?->name)" maxlength="150" required />
    </div>

    <div class="sm:col-span-2">
        <x-crud.field name="description" label="Description" type="textarea" :value="old('description', $team?->description)" maxlength="2000" rows="3" />
    </div>
</div>
