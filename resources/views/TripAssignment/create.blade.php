@extends('layouts.app')

@section('title', 'Assign Trip')
@section('description', 'Assign a transport team, driver, and vehicle to a supply request.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Assign Trip"
            description="Create a trip for an accepted supply request."
            :back-url="route('role.trip-assignments.index', ['roleSlug' => request()->route('roleSlug')])"
            back-label="Back to trips"
        />

        @if ($acceptedRequests->isEmpty())
            <x-crud.panel>
                <div class="py-10 text-center">
                    <p class="text-sm font-semibold text-slate-800">No accepted supply requests available</p>
                    <p class="mt-1 text-sm text-slate-500">A request must be accepted and assigned to your transport team first.</p>
                </div>
            </x-crud.panel>
        @else
            <x-crud.panel>
                <form action="{{ route('role.trip-assignments.assign', ['roleSlug' => request()->route('roleSlug')]) }}"
                    method="POST" class="space-y-6">
                    @csrf

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="space-y-1.5 sm:col-span-2">
                            <label for="supply_request_id" class="field-label">Supply request</label>
                            <select id="supply_request_id" name="supply_request_id" class="form-input w-full" required>
                                <option value="">Select accepted supply request</option>
                                @foreach ($acceptedRequests as $requestItem)
                                    <option value="{{ $requestItem->id }}"
                                        data-team-id="{{ $requestItem->transport_team_id }}"
                                        data-scheduled-at="{{ $requestItem->transport_scheduled_at?->format('Y-m-d\TH:i') }}"
                                        data-accepted-quantity="{{ $requestItem->accepted_quantity }}"
                                        data-assigned-tonnage="{{ $requestItem->tripAssignments->sum('planned_tonnage') }}"
                                        @selected(old('supply_request_id') == $requestItem->id)>
                                        {{ $requestItem->request_number }} — {{ $requestItem->farmer?->name }} — {{ number_format((float) $requestItem->accepted_quantity, 2) }} tons
                                        — {{ number_format((float) (max(0, (float) $requestItem->accepted_quantity - (float) $requestItem->tripAssignments->sum('planned_tonnage'))), 2) }} tons remaining
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('supply_request_id')" />
                        </div>

                        <input type="hidden" id="transport_team_id" name="transport_team_id" value="{{ old('transport_team_id') }}">

                        <div class="space-y-1.5">
                            <label for="driver_team_member_id" class="field-label">Driver</label>
                            <select id="driver_team_member_id" name="driver_team_member_id" class="form-input w-full" required>
                                <option value="">Select driver</option>
                                @foreach ($drivers as $driver)
                                    <option value="{{ $driver->id }}"
                                        data-team-id="{{ $driver->transport_team_id }}"
                                        @selected(old('driver_team_member_id') == $driver->id)>
                                        {{ $driver->name ?: ($driver->factoryMembership?->user?->name ?: $driver->factoryMembership?->user?->email ?: 'Unknown driver') }}
                                        — {{ $driver->phone ?: ($driver->factoryMembership?->user?->phone ?: 'No phone') }}
                                        — {{ $driver->transportTeam?->name }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('driver_team_member_id')" />
                            @if ($drivers->isEmpty())
                                <p class="text-xs text-amber-700">No available drivers. Drivers in an in-transit trip cannot be assigned again.</p>
                            @endif
                        </div>

                        <div class="space-y-1.5">
                            <label for="vehicle_id" class="field-label">Vehicle</label>
                            <select id="vehicle_id" name="vehicle_id" class="form-input w-full" required>
                                <option value="">Select vehicle</option>
                                @foreach ($vehicles as $vehicle)
                                    <option value="{{ $vehicle->id }}"
                                        data-capacity="{{ $vehicle->capacity_tons }}"
                                        @selected(old('vehicle_id') == $vehicle->id)>
                                        {{ $vehicle->registration_number }}
                                        — {{ number_format((float) $vehicle->capacity_tons, 2) }} tons
                                        — {{ $vehicle->factory?->name ?: 'Unknown factory' }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('vehicle_id')" />
                            @if ($vehicles->isEmpty())
                                <p class="text-xs text-amber-700">No available vehicles. Vehicles in an in-transit trip cannot be assigned again.</p>
                            @endif
                        </div>

                        <div class="space-y-1.5">
                            <label for="planned_tonnage" class="field-label">Planned tonnage</label>
                            <input id="planned_tonnage" name="planned_tonnage" type="number" min="0.01" step="0.01"
                                value="{{ old('planned_tonnage') }}" class="form-input w-full" required>
                            <x-input-error :messages="$errors->get('planned_tonnage')" />
                        </div>

                        <div class="space-y-1.5">
                            <label for="scheduled_at" class="field-label">Scheduled date and time</label>
                            <input id="scheduled_at" name="scheduled_at" type="datetime-local"
                                value="{{ old('scheduled_at') }}" class="form-input w-full" required>
                            <x-input-error :messages="$errors->get('scheduled_at')" />
                        </div>

                        <div class="space-y-1.5 sm:col-span-2">
                            <label for="notes" class="field-label">Notes</label>
                            <textarea id="notes" name="notes" rows="3" maxlength="2000"
                                class="form-input w-full" placeholder="Optional trip instructions">{{ old('notes') }}</textarea>
                            <x-input-error :messages="$errors->get('notes')" />
                        </div>
                    </div>

                    <x-crud.form-actions
                        :cancel-url="route('role.trip-assignments.index', ['roleSlug' => request()->route('roleSlug')])"
                        submit-label="Assign trip"
                        loading-label="Assigning trip"
                    />
                </form>
            </x-crud.panel>
        @endif
    </section>

    <script>
        const requestSelect = document.getElementById('supply_request_id');
        const teamInput = document.getElementById('transport_team_id');
        const scheduledAtInput = document.getElementById('scheduled_at');
        const tonnageInput = document.getElementById('planned_tonnage');
        const vehicleSelect = document.getElementById('vehicle_id');
        let remainingTonnage = 0;

        const updatePlannedTonnage = () => {
            const selectedVehicle = vehicleSelect?.options[vehicleSelect.selectedIndex];
            const vehicleCapacity = Number(selectedVehicle?.dataset.capacity || 0);

            if (vehicleCapacity > 0 && remainingTonnage > 0) {
                tonnageInput.value = Math.min(vehicleCapacity, remainingTonnage).toFixed(2);
                return;
            }

            if (remainingTonnage > 0) {
                tonnageInput.value = remainingTonnage.toFixed(2);
            }
        };

        requestSelect?.addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            teamInput.value = selectedOption?.dataset.teamId || '';

            if (selectedOption?.dataset.scheduledAt) {
                scheduledAtInput.value = selectedOption.dataset.scheduledAt;
            }

            const acceptedQuantity = Number(selectedOption?.dataset.acceptedQuantity || 0);
            const assignedTonnage = Number(selectedOption?.dataset.assignedTonnage || 0);
            remainingTonnage = Math.max(0, acceptedQuantity - assignedTonnage);

            if (acceptedQuantity > 0) {
                tonnageInput.max = remainingTonnage.toFixed(2);
                updatePlannedTonnage();
            }
        });

        vehicleSelect?.addEventListener('change', updatePlannedTonnage);
        requestSelect?.dispatchEvent(new Event('change'));
    </script>
@endsection