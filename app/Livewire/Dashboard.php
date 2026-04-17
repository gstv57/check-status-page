<?php

namespace App\Livewire;

use App\Enums\MonitorRunStatus;
use App\Enums\PermissionName;
use App\Models\Entity;
use App\Models\Monitor;
use App\Models\MonitorResult;
use App\Models\MonitorRun;
use App\Models\System;
use App\Models\SystemRoute;
use App\Models\User;
use App\Notifications\MonitorRunAlertNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    use AuthorizesRequests;

    #[Url(as: 'system')]
    public string $systemId = '';

    #[Url(as: 'entity')]
    public string $entityId = '';

    /**
     * Authorize access to the dashboard.
     */
    public function mount(): void
    {
        $this->authorize(PermissionName::DashboardView->value);
    }

    /**
     * Reset the entity filter when the selected system changes.
     */
    public function updatedSystemId(): void
    {
        if (
            $this->entityId !== ''
            && ! $this->filterEntities->contains('id', (int) $this->entityId)
        ) {
            $this->entityId = '';
        }
    }

    /**
     * Clear the active dashboard filters.
     */
    public function clearFilters(): void
    {
        $this->reset('systemId', 'entityId');
    }

    /**
     * Mark a specific monitor alert as read.
     */
    public function markAlertAsRead(string $notificationId): void
    {
        $notification = $this->currentUser()
            ->notifications()
            ->where('type', MonitorRunAlertNotification::class)
            ->findOrFail($notificationId);

        $notification->markAsRead();
    }

    /**
     * Mark all monitor alerts as read.
     */
    public function markAllAlertsAsRead(): void
    {
        $this->currentUser()
            ->unreadNotifications()
            ->where('type', MonitorRunAlertNotification::class)
            ->update(['read_at' => now()]);
    }

    /**
     * Get the systems available to the current user.
     */
    #[Computed]
    public function systems(): Collection
    {
        return $this->systemsQuery()
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Get the entities available for the current filters.
     */
    #[Computed]
    public function filterEntities(): Collection
    {
        return $this->entitiesQuery()
            ->orderBy('name')
            ->get(['id', 'system_id', 'name']);
    }

    /**
     * Determine whether any dashboard filter is active.
     */
    #[Computed]
    public function hasActiveFilters(): bool
    {
        return $this->systemId !== '' || $this->entityId !== '';
    }

    /**
     * Total number of active monitors.
     */
    #[Computed]
    public function activeMonitorsCount(): int
    {
        return $this->monitorsQuery()
            ->where('is_active', true)
            ->count();
    }

    /**
     * Global success rate across all completed runs (last 30 days).
     */
    #[Computed]
    public function globalSuccessRate(): ?float
    {
        $totals = $this->monitorRunsQuery()
            ->whereIn('status', [MonitorRunStatus::Completed->value, MonitorRunStatus::Partial->value])
            ->where('started_at', '>=', now()->subDays(30))
            ->selectRaw('SUM(success_count) as successes, SUM(total_routes) as total')
            ->first();

        if (! $totals || (int) $totals->total === 0) {
            return null;
        }

        return round(($totals->successes / $totals->total) * 100, 1);
    }

    /**
     * Average response time in ms across all runs (last 30 days).
     */
    #[Computed]
    public function averageResponseTimeMs(): ?int
    {
        $avg = $this->monitorRunsQuery()
            ->whereIn('status', [MonitorRunStatus::Completed->value, MonitorRunStatus::Partial->value])
            ->where('started_at', '>=', now()->subDays(30))
            ->whereNotNull('average_response_time_ms')
            ->avg('average_response_time_ms');

        return $avg !== null ? (int) round($avg) : null;
    }

    /**
     * Total number of registered routes in the current scope.
     */
    #[Computed]
    public function totalRoutes(): int
    {
        return $this->systemRoutesQuery()->count();
    }

    /**
     * Number of individual route checks performed today.
     */
    #[Computed]
    public function checksToday(): int
    {
        return $this->monitorResultsQuery()
            ->where('started_at', '>=', now()->startOfDay())
            ->count();
    }

    /**
     * HTTP status code distribution for the last 30 days.
     *
     * @return array{segments: array<int, array{label: string, count: int, color: string}>, total: int}
     */
    #[Computed]
    public function httpStatusDistribution(): array
    {
        $results = $this->monitorResultsQuery()
            ->where('started_at', '>=', now()->subDays(30))
            ->whereNotNull('status_code')
            ->selectRaw("
                SUM(CASE WHEN status_code BETWEEN 200 AND 299 THEN 1 ELSE 0 END) as s2xx,
                SUM(CASE WHEN status_code BETWEEN 300 AND 399 THEN 1 ELSE 0 END) as s3xx,
                SUM(CASE WHEN status_code BETWEEN 400 AND 499 THEN 1 ELSE 0 END) as s4xx,
                SUM(CASE WHEN status_code BETWEEN 500 AND 599 THEN 1 ELSE 0 END) as s5xx
            ")
            ->first();

        $connectionErrors = $this->monitorResultsQuery()
            ->where('started_at', '>=', now()->subDays(30))
            ->whereNull('status_code')
            ->where('is_success', false)
            ->count();

        $segments = [
            ['label' => '2xx', 'count' => (int) ($results?->s2xx ?? 0), 'color' => 'bg-emerald-500'],
            ['label' => '3xx', 'count' => (int) ($results?->s3xx ?? 0), 'color' => 'bg-sky-400'],
            ['label' => '4xx', 'count' => (int) ($results?->s4xx ?? 0), 'color' => 'bg-amber-400'],
            ['label' => '5xx', 'count' => (int) ($results?->s5xx ?? 0), 'color' => 'bg-rose-500'],
            ['label' => 'Erro', 'count' => $connectionErrors, 'color' => 'bg-zinc-400'],
        ];

        $total = array_sum(array_column($segments, 'count'));

        return ['segments' => $segments, 'total' => $total];
    }

    /**
     * Last 10 monitor runs across the current scope.
     */
    #[Computed]
    public function recentRuns(): Collection
    {
        return $this->monitorRunsQuery()
            ->with('monitor:id,name')
            ->orderByDesc('started_at')
            ->limit(10)
            ->get(['id', 'monitor_id', 'status', 'success_count', 'failure_count', 'total_routes', 'started_at', 'finished_at']);
    }

    /**
     * Per-monitor status cards with latest run, sparkline data, and next run time.
     */
    #[Computed]
    public function monitorCards(): Collection
    {
        $monitors = $this->monitorsQuery()
            ->with([
                'entity:id,name,url',
                'latestRun',
            ])
            ->orderBy('name')
            ->get();

        $monitorIds = $monitors->pluck('id')->all();

        $runsByMonitor = $this->monitorRunsQuery()
            ->whereIn('monitor_id', $monitorIds)
            ->whereIn('status', [MonitorRunStatus::Completed->value, MonitorRunStatus::Partial->value])
            ->orderBy('started_at', 'desc')
            ->get(['id', 'monitor_id', 'success_count', 'total_routes', 'started_at'])
            ->groupBy('monitor_id')
            ->map(fn (Collection $runs) => $runs->take(10)->reverse()->values());

        return $monitors->map(function (Monitor $monitor) use ($runsByMonitor): array {
            $runs = $runsByMonitor->get($monitor->id, collect());

            return [
                'monitor' => $monitor,
                'sparkline' => $this->buildSparklinePath($runs),
                'sparkline_points' => $runs->map(fn (MonitorRun $run): array => [
                    'success_pct' => $run->total_routes > 0 ? round(($run->success_count / $run->total_routes) * 100) : 0,
                    'started_at' => $run->started_at,
                ])->values()->all(),
            ];
        });
    }

    /**
     * Top 10 slowest routes (last 30 days, only successful checks).
     *
     * @return Collection<int, object>
     */
    #[Computed]
    public function slowestRoutes(): Collection
    {
        return $this->monitorResultsQuery()
            ->where('is_success', true)
            ->where('started_at', '>=', now()->subDays(30))
            ->whereNotNull('response_time_ms')
            ->selectRaw('route_name, path, ROUND(AVG(response_time_ms)) as avg_ms, COUNT(*) as checks')
            ->groupBy('route_name', 'path')
            ->orderByDesc('avg_ms')
            ->limit(10)
            ->get();
    }

    /**
     * Most unstable routes in the current scope.
     *
     * @return Collection<int, object>
     */
    #[Computed]
    public function unstableRoutes(): Collection
    {
        return $this->monitorResultsQuery()
            ->where('started_at', '>=', now()->subDays(30))
            ->selectRaw('route_name, path, COUNT(*) as checks')
            ->selectRaw('SUM(CASE WHEN is_success THEN 0 ELSE 1 END) as failures')
            ->selectRaw('ROUND((SUM(CASE WHEN is_success THEN 0 ELSE 1 END) * 100.0) / COUNT(*), 1) as failure_rate')
            ->groupBy('route_name', 'path')
            ->havingRaw('COUNT(*) >= 3')
            ->orderByDesc('failure_rate')
            ->orderByDesc('failures')
            ->limit(10)
            ->get();
    }

    /**
     * Error type breakdown for the last 30 days.
     *
     * @return Collection<int, array{label: string, total: int, type: string}>
     */
    #[Computed]
    public function errorBreakdown(): Collection
    {
        $httpErrors = $this->monitorResultsQuery()
            ->where('is_success', false)
            ->where('started_at', '>=', now()->subDays(30))
            ->whereNotNull('status_code')
            ->selectRaw('CAST(status_code AS TEXT) as label, COUNT(*) as total')
            ->groupBy('status_code')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($result): array => [
                'label' => 'HTTP '.$result->label,
                'total' => (int) $result->total,
                'type' => 'http',
            ]);

        $typeErrors = $this->monitorResultsQuery()
            ->where('is_success', false)
            ->where('started_at', '>=', now()->subDays(30))
            ->whereNotNull('error_type')
            ->selectRaw('error_type as label, COUNT(*) as total')
            ->groupBy('error_type')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($result): array => [
                'label' => $result->label,
                'total' => (int) $result->total,
                'type' => 'connection',
            ]);

        return $httpErrors->concat($typeErrors)->sortByDesc('total')->values();
    }

    /**
     * Uptime % per monitor (last 30 days).
     *
     * @return Collection<int, array{name: string, entity: string, uptime: float|null, checks: int}>
     */
    #[Computed]
    public function monitorUptimes(): Collection
    {
        $monitorIds = $this->monitorsQuery()->pluck('id', 'id');

        if ($monitorIds->isEmpty()) {
            return collect();
        }

        $stats = $this->monitorRunsQuery()
            ->whereIn('monitor_id', $monitorIds->keys())
            ->whereIn('status', [MonitorRunStatus::Completed->value, MonitorRunStatus::Partial->value])
            ->where('started_at', '>=', now()->subDays(30))
            ->selectRaw('monitor_id, SUM(success_count) as successes, SUM(total_routes) as total')
            ->groupBy('monitor_id')
            ->get()
            ->keyBy('monitor_id');

        return $this->monitorsQuery()
            ->with('entity:id,name')
            ->whereIn('id', $monitorIds->keys())
            ->orderBy('name')
            ->get(['id', 'name', 'entity_id'])
            ->map(function (Monitor $monitor) use ($stats): array {
                $row = $stats->get($monitor->id);
                $total = (int) ($row?->total ?? 0);
                $successes = (int) ($row?->successes ?? 0);

                return [
                    'name' => $monitor->name,
                    'entity' => $monitor->entity->name,
                    'uptime' => $total > 0 ? round(($successes / $total) * 100, 1) : null,
                    'checks' => $total,
                ];
            })
            ->sortByDesc('uptime')
            ->values();
    }

    /**
     * Upcoming recurring monitors (next 24 h).
     */
    #[Computed]
    public function upcomingRuns(): Collection
    {
        return $this->monitorsQuery()
            ->with('entity:id,name')
            ->where('is_active', true)
            ->where('schedule_type', 'recurring')
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<=', now()->addHours(24))
            ->orderBy('next_run_at')
            ->get(['id', 'name', 'entity_id', 'next_run_at', 'interval_minutes']);
    }

    /**
     * Recent monitor alerts for the authenticated user.
     *
     * @return Collection<int, DatabaseNotification>
     */
    #[Computed]
    public function recentAlerts(): Collection
    {
        return $this->currentUser()
            ->notifications()
            ->where('type', MonitorRunAlertNotification::class)
            ->latest()
            ->limit(20)
            ->get()
            ->filter(function (DatabaseNotification $notification): bool {
                $data = $notification->data;

                if ($this->systemId !== '' && (int) ($data['system_id'] ?? 0) !== (int) $this->systemId) {
                    return false;
                }

                if ($this->entityId !== '' && (int) ($data['entity_id'] ?? 0) !== (int) $this->entityId) {
                    return false;
                }

                return true;
            })
            ->take(8)
            ->values();
    }

    /**
     * Count unread alerts in the current scope.
     */
    #[Computed]
    public function unreadAlertsCount(): int
    {
        return $this->recentAlerts
            ->whereNull('read_at')
            ->count();
    }

    /**
     * Build an SVG polyline points string from a collection of runs.
     *
     * @param  Collection<int, MonitorRun>  $runs
     */
    protected function buildSparklinePath(Collection $runs): string
    {
        if ($runs->isEmpty()) {
            return '';
        }

        $width = 120;
        $height = 32;
        $count = $runs->count();

        $points = $runs->values()->map(function (MonitorRun $run, int $index) use ($width, $height, $count): string {
            $pct = $run->total_routes > 0 ? ($run->success_count / $run->total_routes) : 0;
            $x = $count === 1 ? $width / 2 : ($index / ($count - 1)) * $width;
            $y = $height - ($pct * ($height - 4)) - 2;

            return "{$x},{$y}";
        });

        return $points->implode(' ');
    }

    /**
     * Get the base systems query for the current user.
     */
    protected function systemsQuery(): Builder
    {
        return System::query()
            ->when(
                ! $this->currentUser()->isGlobal(),
                fn (Builder $query) => $query->whereIn('id', Entity::query()
                    ->accessibleBy($this->currentUser())
                    ->select('system_id')
                    ->distinct()),
            )
            ->when($this->systemId !== '', fn (Builder $query) => $query->whereKey((int) $this->systemId));
    }

    /**
     * Get the base entities query for the current user.
     */
    protected function entitiesQuery(): Builder
    {
        return Entity::query()
            ->accessibleBy($this->currentUser())
            ->when($this->systemId !== '', fn (Builder $query) => $query->where('system_id', (int) $this->systemId))
            ->when($this->entityId !== '', fn (Builder $query) => $query->whereKey((int) $this->entityId));
    }

    /**
     * Get the base monitors query for the current dashboard scope.
     */
    protected function monitorsQuery(): Builder
    {
        return Monitor::query()
            ->accessibleBy($this->currentUser())
            ->when(
                $this->systemId !== '',
                fn (Builder $query) => $query->whereHas('entity', fn (Builder $entityQuery) => $entityQuery->where('system_id', (int) $this->systemId)),
            )
            ->when($this->entityId !== '', fn (Builder $query) => $query->where('entity_id', (int) $this->entityId));
    }

    /**
     * Get the base monitor runs query for the current dashboard scope.
     */
    protected function monitorRunsQuery(): Builder
    {
        return MonitorRun::query()
            ->accessibleBy($this->currentUser())
            ->when(
                $this->systemId !== '',
                fn (Builder $query) => $query->whereHas('monitor.entity', fn (Builder $entityQuery) => $entityQuery->where('system_id', (int) $this->systemId)),
            )
            ->when(
                $this->entityId !== '',
                fn (Builder $query) => $query->whereHas('monitor', fn (Builder $monitorQuery) => $monitorQuery->where('entity_id', (int) $this->entityId)),
            );
    }

    /**
     * Get the base monitor results query for the current dashboard scope.
     */
    protected function monitorResultsQuery(): Builder
    {
        return MonitorResult::query()
            ->accessibleBy($this->currentUser())
            ->when(
                $this->systemId !== '',
                fn (Builder $query) => $query->whereHas('run.monitor.entity', fn (Builder $entityQuery) => $entityQuery->where('system_id', (int) $this->systemId)),
            )
            ->when(
                $this->entityId !== '',
                fn (Builder $query) => $query->whereHas('run.monitor', fn (Builder $monitorQuery) => $monitorQuery->where('entity_id', (int) $this->entityId)),
            );
    }

    /**
     * Get the base routes query for the current dashboard scope.
     */
    protected function systemRoutesQuery(): Builder
    {
        return SystemRoute::query()
            ->when(
                ! $this->currentUser()->isGlobal(),
                fn (Builder $query) => $query->whereIn('system_id', Entity::query()
                    ->accessibleBy($this->currentUser())
                    ->select('system_id')
                    ->distinct()),
            )
            ->when($this->systemId !== '', fn (Builder $query) => $query->where('system_id', (int) $this->systemId))
            ->when(
                $this->entityId !== '' && $this->systemId === '',
                fn (Builder $query) => $query->whereIn('system_id', Entity::query()
                    ->whereKey((int) $this->entityId)
                    ->select('system_id')),
            );
    }

    public function render(): View
    {
        return view('livewire.dashboard');
    }

    /**
     * Get the authenticated user.
     */
    protected function currentUser(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
