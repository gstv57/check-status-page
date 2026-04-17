<?php

namespace App\Actions\Monitors;

use App\Enums\MonitorRunStatus;
use App\Jobs\CheckMonitorRouteJob;
use App\Jobs\FinalizeMonitorRunJob;
use App\Models\Monitor;
use App\Models\MonitorRun;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;
use Throwable;

class StartMonitorRunAction
{
    public function __construct(
        protected DispatchMonitorRunFailureNotificationsAction $dispatchMonitorRunFailureNotifications,
    ) {}

    /**
     * Create a monitor run and dispatch one job per route.
     */
    public function __invoke(Monitor $monitor): MonitorRun
    {
        $monitor->loadMissing('entity.system.routes', 'selectedRoutes');

        $startedAt = now();
        $baseUrl = $monitor->resolvedBaseUrl();
        $routes = $monitor->usesSelectedRoutes()
            ? $monitor->selectedRoutes->sortBy('name')->values()
            : $monitor->entity->system->routes->sortBy('name')->values();

        $run = $monitor->runs()->create([
            'status' => MonitorRunStatus::Running,
            'base_url' => $baseUrl,
            'total_routes' => $routes->count(),
            'started_at' => $startedAt,
        ]);

        $monitor->forceFill([
            'last_run_started_at' => $startedAt,
            'last_run_finished_at' => null,
            'next_run_at' => $monitor->is_active && $monitor->isRecurring() && $monitor->interval_minutes
                ? $startedAt->copy()->addMinutes($monitor->interval_minutes)
                : null,
        ])->save();

        if ($baseUrl === '') {
            return $this->failRun($run, $monitor, 'A base URL do monitor está vazia.');
        }

        if ($routes->isEmpty()) {
            return $this->failRun($run, $monitor, 'O sistema da entidade não possui rotas cadastradas.');
        }

        $delayMs = (int) ($monitor->request_delay_ms ?? 0);

        $jobs = $routes->values()->map(function ($route, int $index) use ($run, $baseUrl, $monitor, $delayMs) {
            $job = new CheckMonitorRouteJob(
                monitorRunId: $run->id,
                systemRouteId: $route->id,
                routeName: $route->name,
                path: $route->path,
                baseUrl: $baseUrl,
                timeoutSeconds: $monitor->timeout_seconds,
                expectedStatusFrom: $monitor->expected_status_from,
                expectedStatusTo: $monitor->expected_status_to,
            );

            if ($delayMs > 0 && $index > 0) {
                $job->delay(now()->addMilliseconds($index * $delayMs));
            }

            return $job;
        })->all();

        $runId = $run->id;

        try {
            $batch = Bus::batch($jobs)
                ->name(sprintf('monitor-run-%d', $runId))
                ->allowFailures()
                ->finally(function (Batch $batch) use ($runId): void {
                    FinalizeMonitorRunJob::dispatch($runId);
                })
                ->dispatch();
        } catch (Throwable $e) {
            return $this->failRun($run, $monitor, 'Erro ao criar o lote de jobs: '.$e->getMessage());
        }

        $run->update([
            'batch_id' => $batch->id,
        ]);

        return $run->fresh();
    }

    /**
     * Mark the monitor run as failed without dispatching route jobs.
     */
    protected function failRun(MonitorRun $run, Monitor $monitor, string $message): MonitorRun
    {
        $finishedAt = now();

        $run->update([
            'status' => MonitorRunStatus::Failed,
            'error_message' => $message,
            'finished_at' => $finishedAt,
        ]);

        $monitor->forceFill([
            'last_run_finished_at' => $finishedAt,
        ])->save();

        ($this->dispatchMonitorRunFailureNotifications)($run->fresh('monitor.entity.system'));

        return $run->fresh();
    }
}
