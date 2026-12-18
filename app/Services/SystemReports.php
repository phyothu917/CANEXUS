<?php

namespace App\Services;

use App\Contracts\SystemReportInterface;
use App\Models\DeliveryRecord;
use App\Models\Factory;
use App\Models\SupplyRequest;
use App\Models\SystemReport;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class SystemReports extends Common
{
    public function __construct(SystemReportInterface $systemReport)
    {
        parent::__construct($systemReport);
    }

    public function getModelInstance(): SystemReport
    {
        return new SystemReport();
    }

    public function allByRole(?string $role = null): array
    {
        return [];
    }

    public function getIndexData(): array
    {
        $filters = request()->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);
        $from = isset($filters['from_date'])
            ? Carbon::parse($filters['from_date'])->startOfDay()
            : null;
        $to = isset($filters['to_date'])
            ? Carbon::parse($filters['to_date'])->endOfDay()
            : null;

        $users = $this->applyPeriod(User::query(), 'created_at', $from, $to);
        $factories = $this->applyPeriod(Factory::query(), 'created_at', $from, $to);
        $requests = $this->applyPeriod(SupplyRequest::query(), 'created_at', $from, $to);
        $deliveries = $this->applyPeriod(DeliveryRecord::query(), 'weighed_at', $from, $to);

        $requestStatuses = $this->statusCounts(
            clone $requests,
            'supply_requests',
            'status_id',
            'request_status'
        );

        return [
            'filters' => [
                'from_date' => $filters['from_date'] ?? '',
                'to_date' => $filters['to_date'] ?? '',
            ],
            'report' => [
                'users' => (clone $users)->count(),
                'verified_users' => (clone $users)->whereNotNull('email_verified_at')->count(),
                'active_users' => (clone $users)->where('is_active', true)->count(),
                'factories' => (clone $factories)->count(),
                'active_factories' => (clone $factories)->where('is_active', true)->count(),
                'supply_requests' => (clone $requests)->count(),
                'accepted_requests' => $requestStatuses['accepted'] ?? 0,
                'accepted_tons' => (float) (clone $requests)
                    ->whereHas('statusItem', fn (Builder $query) => $query->where('key', 'accepted'))
                    ->sum('accepted_quantity'),
                'deliveries' => (clone $deliveries)->count(),
                'delivered_tons' => (float) (clone $deliveries)->sum('net_weight_tons'),
                'requests_by_status' => $requestStatuses,
                'users_by_role' => $this->usersByRole($from, $to),
                'top_factories' => $this->topFactories($from, $to),
                'monthly_activity' => $this->monthlyActivity(),
            ],
        ];
    }

    private function applyPeriod(
        Builder $query,
        string $column,
        ?Carbon $from,
        ?Carbon $to
    ): Builder {
        return $query
            ->when($from, fn (Builder $builder) => $builder->where($column, '>=', $from))
            ->when($to, fn (Builder $builder) => $builder->where($column, '<=', $to));
    }

    private function statusCounts(
        Builder $query,
        string $table,
        string $foreignKey,
        string $alias
    ): array {
        return $query
            ->join(
                "master_data_items as {$alias}",
                "{$table}.{$foreignKey}",
                '=',
                "{$alias}.id"
            )
            ->selectRaw("{$alias}.key as status_key, COUNT(*) as total")
            ->groupBy("{$alias}.key")
            ->pluck('total', 'status_key')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    private function usersByRole(?Carbon $from, ?Carbon $to): array
    {
        return \App\Models\Role::query()
            ->where('guard_name', 'web')
            ->withCount([
                'assignedUsers' => fn (Builder $query) => $this->applyPeriod(
                    $query,
                    'created_at',
                    $from,
                    $to
                ),
            ])
            ->orderByDesc('assigned_users_count')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($role): array => [
                'name' => $role->name,
                'count' => (int) $role->assigned_users_count,
            ])
            ->all();
    }

    private function topFactories(?Carbon $from, ?Carbon $to): array
    {
        return Factory::query()
            ->withCount([
                'supplyRequests' => fn (Builder $query) => $this->applyPeriod(
                    $query,
                    'created_at',
                    $from,
                    $to
                ),
            ])
            ->orderByDesc('supply_requests_count')
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name', 'is_active'])
            ->map(fn (Factory $factory): array => [
                'name' => $factory->name,
                'is_active' => $factory->is_active,
                'requests' => (int) $factory->supply_requests_count,
            ])
            ->all();
    }

    private function monthlyActivity(): array
    {
        $start = now()->subMonths(5)->startOfMonth();
        $end = now()->endOfMonth();
        $userCounts = $this->monthlyCounts(User::query(), 'created_at', $start, $end);
        $requestCounts = $this->monthlyCounts(SupplyRequest::query(), 'created_at', $start, $end);
        $deliveryCounts = $this->monthlyCounts(DeliveryRecord::query(), 'weighed_at', $start, $end);
        $months = [];

        for ($month = $start->copy(); $month->lte($end); $month->addMonth()) {
            $key = $month->format('Y-m');
            $months[] = [
                'label' => $month->format('M Y'),
                'users' => $userCounts[$key] ?? 0,
                'requests' => $requestCounts[$key] ?? 0,
                'deliveries' => $deliveryCounts[$key] ?? 0,
            ];
        }

        return $months;
    }

    private function monthlyCounts(
        Builder $query,
        string $column,
        Carbon $start,
        Carbon $end
    ): array {
        $expression = "DATE_FORMAT({$column}, '%Y-%m')";

        return $query
            ->whereBetween($column, [$start, $end])
            ->selectRaw("{$expression} as month_key, COUNT(*) as total")
            ->groupByRaw($expression)
            ->pluck('total', 'month_key')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }
}
