@php
    $fixedRequest = $fixedRequest ?? null;
    $formId = $fixedRequest ? 'assign-trip-' . $fixedRequest->id : 'assign-trip';
    $collectionStartDate = $fixedRequest?->transport_start_date?->format('Y-m-d');
    $collectionEndDate = $fixedRequest?->transport_end_date?->format('Y-m-d');
    $availableDrivers = $fixedRequest
        ? $drivers->where('transport_team_id', $fixedRequest->transport_team_id)
        : $drivers;
    $remainingTonnage = $fixedRequest
        ? max(0, (float) $fixedRequest->accepted_quantity - (float) $fixedRequest->tripAssignments->sum('planned_tonnage'))
        : 0;
@endphp

<div
    data-trip-assignment-fields
    @if ($fixedRequest)
        data-remaining-tonnage="{{ $remainingTonnage }}"
        data-start-date="{{ $collectionStartDate }}"
        data-end-date="{{ $collectionEndDate }}"
    @endif
>
    <div class="grid gap-5 sm:grid-cols-2">
        <div class="space-y-1.5 sm:col-span-2">
            @if ($fixedRequest)
                <p class="field-label text-left">Supply request</p>
                <input type="hidden" id="{{ $formId }}-supply-request" name="supply_request_id"
                    value="{{ old('supply_request_id', $fixedRequest->id) }}">
                <input type="hidden" name="transport_team_id"
                    value="{{ old('transport_team_id', $fixedRequest->transport_team_id) }}">
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-left">
                    <p class="text-sm font-semibold text-slate-900">
                        {{ $fixedRequest->request_number }} — {{ $fixedRequest->farmer?->name ?? 'Farmer unavailable' }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Collection window:
                        @if ($fixedRequest->transport_start_date && $fixedRequest->transport_end_date)
                            {{ $fixedRequest->transport_start_date->format('d M Y') }}
                            to {{ $fixedRequest->transport_end_date->format('d M Y') }}
                        @else
                            Not set
                        @endif
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ number_format($remainingTonnage, 2) }} tons available to assign
                        · {{ $fixedRequest->transportTeam?->name ?? 'Transport team unavailable' }}
                    </p>
                </div>
            @else
                <label for="{{ $formId }}-supply-request" class="field-label">Supply request</label>
                <select id="{{ $formId }}-supply-request" name="supply_request_id" class="form-input w-full" required>
                    <option value="">Select accepted supply request</option>
                    @foreach ($acceptedRequests as $requestItem)
                        <option value="{{ $requestItem->id }}"
                            data-team-id="{{ $requestItem->transport_team_id }}"
                            data-accepted-quantity="{{ $requestItem->accepted_quantity }}"
                            data-assigned-tonnage="{{ $requestItem->tripAssignments->sum('planned_tonnage') }}"
                            data-start-date="{{ $requestItem->transport_start_date?->format('Y-m-d') }}"
                            data-end-date="{{ $requestItem->transport_end_date?->format('Y-m-d') }}"
                            @selected(old('supply_request_id') == $requestItem->id)>
                            {{ $requestItem->request_number }} — {{ $requestItem->farmer?->name }} — {{ number_format((float) $requestItem->accepted_quantity, 2) }} tons
                            — {{ number_format((float) (max(0, (float) $requestItem->accepted_quantity - (float) $requestItem->tripAssignments->sum('planned_tonnage'))), 2) }} tons remaining
                            @if ($requestItem->transport_start_date && $requestItem->transport_end_date)
                                — Collection window: {{ $requestItem->transport_start_date->format('d M Y') }}
                                to {{ $requestItem->transport_end_date->format('d M Y') }}
                            @else
                                — Collection window not set
                            @endif
                        </option>
                    @endforeach
                </select>
                <input type="hidden" name="transport_team_id" value="{{ old('transport_team_id') }}">
            @endif
            <x-input-error :messages="$errors->get('supply_request_id')" />
        </div>

        <div class="space-y-1.5">
            <label for="{{ $formId }}-driver" class="field-label">Driver</label>
            <select id="{{ $formId }}-driver" name="driver_team_member_id" class="form-input w-full truncate pr-12" required>
                <option value="">Select driver</option>
                @foreach ($availableDrivers as $driver)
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
            @if ($availableDrivers->isEmpty())
                <p class="text-xs text-amber-700">No available drivers. Drivers in an in-transit trip cannot be assigned again.</p>
            @endif
        </div>

        <div class="space-y-1.5">
            <label for="{{ $formId }}-vehicle" class="field-label">Vehicle</label>
            <select id="{{ $formId }}-vehicle" name="vehicle_id" class="form-input w-full truncate pr-12" required>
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
            <label for="{{ $formId }}-tonnage" class="field-label">Planned tonnage</label>
            <input id="{{ $formId }}-tonnage" name="planned_tonnage" type="number" min="0.01" step="0.01"
                @if ($fixedRequest) max="{{ $remainingTonnage }}" @endif
                value="{{ old('planned_tonnage', $fixedRequest ? $remainingTonnage : '') }}"
                class="form-input w-full" required>
            <x-input-error :messages="$errors->get('planned_tonnage')" />
        </div>

        <div class="space-y-1.5">
            <label for="{{ $formId }}-scheduled-at" class="field-label">Scheduled date and time</label>
            <input id="{{ $formId }}-scheduled-at" name="scheduled_at" type="datetime-local"
                @if ($collectionStartDate && $collectionEndDate)
                    min="{{ $collectionStartDate }}T00:00" max="{{ $collectionEndDate }}T23:59"
                @endif
                @disabled(! $fixedRequest || ! $collectionStartDate || ! $collectionEndDate)
                value="{{ old('scheduled_at') }}"
                class="form-input w-full" required>
            <p class="text-xs text-slate-500">
                @if ($fixedRequest && (! $collectionStartDate || ! $collectionEndDate))
                    The factory has not defined a collection window. This trip cannot be scheduled yet.
                @else
                    Choose a time during the factory-defined collection window; dates outside it are unavailable.
                @endif
            </p>
            <x-input-error :messages="$errors->get('scheduled_at')" />
        </div>

        <div class="space-y-1.5 sm:col-span-2">
            <label for="{{ $formId }}-notes" class="field-label">Notes</label>
            <textarea id="{{ $formId }}-notes" name="notes" rows="3" maxlength="2000"
                class="form-input w-full" placeholder="Optional trip instructions">{{ old('notes') }}</textarea>
            <x-input-error :messages="$errors->get('notes')" />
        </div>
    </div>
</div>

<script>
    (() => {
        const form = document.currentScript.closest('form');
        const fields = form?.querySelector('[data-trip-assignment-fields]');

        if (!form || !fields) {
            return;
        }

        const requestSelect = form.querySelector('select[name="supply_request_id"]');
        const teamInput = form.querySelector('input[name="transport_team_id"]');
        const tonnageInput = form.querySelector('input[name="planned_tonnage"]');
        const vehicleSelect = form.querySelector('select[name="vehicle_id"]');
        const scheduledAtInput = form.querySelector('input[name="scheduled_at"]');
        let remainingTonnage = Number(fields.dataset.remainingTonnage || 0);

        const updateScheduleWindow = (startDate, endDate) => {
            const hasWindow = Boolean(startDate && endDate);

            scheduledAtInput.disabled = !hasWindow;
            scheduledAtInput.min = hasWindow ? `${startDate}T00:00` : '';
            scheduledAtInput.max = hasWindow ? `${endDate}T23:59` : '';

            if (
                hasWindow
                && scheduledAtInput.value
                && (scheduledAtInput.value < scheduledAtInput.min || scheduledAtInput.value > scheduledAtInput.max)
            ) {
                scheduledAtInput.value = '';
            }
        };

        const updatePlannedTonnage = () => {
            const selectedVehicle = vehicleSelect?.options[vehicleSelect.selectedIndex];
            const vehicleCapacity = Number(selectedVehicle?.dataset.capacity || 0);

            if (remainingTonnage <= 0) {
                return;
            }

            tonnageInput.max = remainingTonnage.toFixed(2);
            tonnageInput.value = Math.min(
                vehicleCapacity > 0 ? vehicleCapacity : remainingTonnage,
                remainingTonnage
            ).toFixed(2);
        };

        requestSelect?.addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            teamInput.value = selectedOption?.dataset.teamId || '';

            const acceptedQuantity = Number(selectedOption?.dataset.acceptedQuantity || 0);
            const assignedTonnage = Number(selectedOption?.dataset.assignedTonnage || 0);
            remainingTonnage = Math.max(0, acceptedQuantity - assignedTonnage);
            updateScheduleWindow(selectedOption?.dataset.startDate, selectedOption?.dataset.endDate);
            updatePlannedTonnage();
        });

        vehicleSelect?.addEventListener('change', updatePlannedTonnage);

        if (requestSelect) {
            requestSelect.dispatchEvent(new Event('change'));
        } else {
            updateScheduleWindow(fields.dataset.startDate, fields.dataset.endDate);
            updatePlannedTonnage();
        }
    })();
</script>
