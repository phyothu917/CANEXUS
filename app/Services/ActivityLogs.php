<?php

namespace App\Services;

use App\Contracts\ActivityLogInterface;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActivityLogs extends Common
{
    public function __construct(protected ActivityLogInterface $activityLogRepository)
    {
        parent::__construct($activityLogRepository);
    }

    public function getModelInstance(): ActivityLog
    {
        return new ActivityLog;
    }

    public function getIndexItems(): LengthAwarePaginator
    {
        return $this->activityLogRepository->paginate($this->validatedFilters());
    }

    public function getIndexData(): array
    {
        $filters = $this->validatedFilters();

        return [
            'filters' => [
                'search' => $filters['search'] ?? '',
                'action' => $filters['action'] ?? '',
                'from_date' => $filters['from_date'] ?? '',
                'to_date' => $filters['to_date'] ?? '',
            ],
            'actions' => $this->activityLogRepository->actions(),
        ];
    }

    private function validatedFilters(): array
    {
        return request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', 'string', 'max:100'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);
    }

    /**
     * Record a successful state-changing request without persisting form data.
     */
    public function recordRequest(Request $request, Response $response): void
    {
        $user = $request->user();
        $route = $request->route();

        if (! $user instanceof User || ! $route) {
            return;
        }

        $subject = collect($route->parameters())
            ->first(fn ($parameter): bool => $parameter instanceof Model);
        $routeName = $route->getName() ?? $route->uri();
        $method = strtoupper($request->method());

        $this->activityLogRepository->create([
            'user_id' => $user->exists ? $user->getKey() : null,
            'action' => $routeName,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => "{$method} {$routeName}",
            'properties' => [
                'method' => $method,
                'route' => $routeName,
                'status_code' => $response->getStatusCode(),
            ],
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
        ]);
    }
}
