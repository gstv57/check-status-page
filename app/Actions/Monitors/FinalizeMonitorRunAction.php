<?php

namespace App\Actions\Monitors;

use App\Enums\MonitorRunStatus;
use App\Models\MonitorRun;
use Illuminate\Support\Facades\DB;

class FinalizeMonitorRunAction
{
    public function __construct(
        protected DispatchMonitorRunFailureNotificationsAction $dispatchMonitorRunFailureNotifications,
    ) {}

    /**
     * Finalize the monitor run summary after all route jobs finish.
     */
    public function __invoke(MonitorRun $run): MonitorRun
    {
        $run->loadMissing('monitor');

        $totals = $run->results()
            ->selectRaw('COUNT(*) as total_results')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_success THEN 1 ELSE 0 END), 0) as success_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_success THEN 0 ELSE 1 END), 0) as failure_count')
            ->selectRaw('AVG(response_time_ms) as average_response_time_ms')
            ->first();

        $resultCount = (int) ($totals?->total_results ?? 0);
        $successCount = (int) ($totals?->success_count ?? 0);
        $failureCount = (int) ($totals?->failure_count ?? 0);
        $averageResponseTime = $totals?->average_response_time_ms !== null
            ? (int) round((float) $totals->average_response_time_ms)
            : null;

        $status = match (true) {
            $resultCount === 0 => MonitorRunStatus::Failed,
            $resultCount < $run->total_routes => MonitorRunStatus::Partial,
            $failureCount === 0 => MonitorRunStatus::Completed,
            $successCount === 0 => MonitorRunStatus::Failed,
            default => MonitorRunStatus::Partial,
        };

        $finishedAt = now();

        DB::transaction(function () use (
            $run,
            $status,
            $successCount,
            $failureCount,
            $averageResponseTime,
            $finishedAt,
        ): void {
            $run->update([
                'status' => $status,
                'success_count' => $successCount,
                'failure_count' => $failureCount,
                'average_response_time_ms' => $averageResponseTime,
                'finished_at' => $finishedAt,
            ]);

            $run->monitor->update([
                'last_run_finished_at' => $finishedAt,
            ]);
        });

        $run = $run->fresh('monitor.entity.system');

        ($this->dispatchMonitorRunFailureNotifications)($run);

        return $run;
    }
}
