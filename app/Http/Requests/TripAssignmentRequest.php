<?php

namespace App\Http\Requests;

use App\Models\SupplyRequest;
use App\Models\TransportTeamMember;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;

class TripAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if ($this->routeIs('*.trip-assignments.status.update')) {
            return [
                'status_id' => ['required', 'integer', 'exists:master_data_items,id'],
                'reason' => ['nullable', 'string', 'max:2000'],
            ];
        }

        return [
            'supply_request_id' => ['required', 'integer', 'exists:supply_requests,id'],
            'transport_team_id' => ['required', 'integer', 'exists:transport_teams,id'],
            'driver_team_member_id' => ['required', 'integer', 'exists:transport_team_members,id'],
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'scheduled_at' => ['required', 'date'],
            'planned_tonnage' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator($validator): void
    {
        if ($this->routeIs('*.trip-assignments.status.update')) {
            return;
        }

        $validator->after(function ($validator) {
            $inTransitDriver = TransportTeamMember::query()
                ->whereKey((int) $this->input('driver_team_member_id'))
                ->whereHas('tripAssignments', fn (Builder $query) => $query
                    ->whereHas('status', fn (Builder $statusQuery) => $statusQuery
                        ->whereIn('key', ['in_transit', 'arrived'])))
                ->exists();

            if ($inTransitDriver) {
                $validator->errors()->add(
                    'driver_team_member_id',
                    'This driver is currently assigned to an active trip.'
                );
            }

            $inTransitVehicle = Vehicle::query()
                ->whereKey((int) $this->input('vehicle_id'))
                ->whereHas('tripAssignments', fn (Builder $query) => $query
                    ->whereHas('status', fn (Builder $statusQuery) => $statusQuery
                        ->whereIn('key', ['in_transit', 'arrived'])))
                ->exists();

            if ($inTransitVehicle) {
                $validator->errors()->add(
                    'vehicle_id',
                    'This vehicle is currently assigned to an active trip.'
                );
            }

            $supplyRequest = SupplyRequest::query()
                ->with('tripAssignments')
                ->find($this->input('supply_request_id'));

            if (! $supplyRequest) {
                return;
            }

            $existingTonnage = (float) $supplyRequest->tripAssignments->sum('planned_tonnage');
            $plannedTonnage = (float) $this->input('planned_tonnage', 0);
            $acceptedTonnage = (float) $supplyRequest->accepted_quantity;
            $remainingTonnage = max(0, $acceptedTonnage - $existingTonnage);

            if ($remainingTonnage <= 0) {
                $validator->errors()->add(
                    'supply_request_id',
                    'This supply request has no remaining tonnage for another trip.'
                );
                return;
            }

            if ($plannedTonnage > $remainingTonnage) {
                $validator->errors()->add(
                    'planned_tonnage',
                    'Planned trip tonnage cannot exceed the remaining supply quantity of '
                    . number_format($remainingTonnage, 2)
                    . ' tons.'
                );
            }
        });
    }
}
