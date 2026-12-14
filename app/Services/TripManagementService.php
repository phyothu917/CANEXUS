<?php

namespace App\Services;

use App\Contracts\TripAssignmentInterface;
use App\Models\TripAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class TripManagementService extends Common
{
    protected TripAssignmentInterface $tripRepository;

    public function __construct(TripAssignmentInterface $repository)
    {
        $this->tripRepository = $repository;
        parent::__construct($repository);
    }

    public function assignTransportTeams(User $user, array $supplyRequestIds, int $transportTeamId): Collection
    {
        return $this->tripRepository->assignTransportTeams($user, $supplyRequestIds, $transportTeamId);
    }

    public function getFormData(?Model $model = null): array
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        $data = $this->tripRepository->tripFormData($user);
        if ($model instanceof TripAssignment) {
            $data['data'] = $model;
        }
        return $data;
    }

    public function getShowData(TripAssignment $trip): array
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return [
            'statuses' => $this->tripRepository->tripFormData($user)['statuses'],
        ];
    }
}