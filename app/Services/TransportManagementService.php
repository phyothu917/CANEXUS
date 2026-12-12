<?php

namespace App\Services;

use App\Contracts\TransportManagementInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class TransportManagementService extends Common
{
    protected TransportManagementInterface $transportRepository;

    public function __construct(
        TransportManagementInterface $repository,
        private readonly ?string $factoryRelation = null
    ) {
        $this->transportRepository = $repository;
        parent::__construct($repository);
    }

    public function getIndexData(): array
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return $this->transportRepository->getIndexData(
            $user,
            strtolower(class_basename($this)),
            $this->factoryRelation,
            request()->query(),
        );
    }

    public function getFormData(?Model $model = null): array
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        $factoryId = request()->old('factory_id');

        return $this->transportRepository->getFormData(
            $user,
            $model,
            $factoryId === null ? null : (int) $factoryId,
        );
    }

    public static function isTransportLeader(?User $user): bool
    {
        return strtolower($user?->role?->name ?? '') === 'transport_leader';
    }
}
