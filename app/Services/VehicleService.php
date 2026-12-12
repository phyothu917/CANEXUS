<?php

namespace App\Services;

use App\Contracts\VehicleInterface;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;

class VehicleService extends TransportManagementService
{
    private VehicleInterface $vehicleRepository;

    public function __construct(VehicleInterface $repository)
    {
        $this->vehicleRepository = $repository;
        parent::__construct($repository);
    }

    public function getShowData(Model $model): array
    {
        if (! $model instanceof Vehicle) {
            throw new \InvalidArgumentException('Vehicle details require a vehicle model.');
        }

        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return $this->vehicleRepository->getDetailsData($model, $user);
    }
}
