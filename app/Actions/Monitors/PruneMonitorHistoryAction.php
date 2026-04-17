<?php

namespace App\Actions\Monitors;

use App\Enums\MonitorRunStatus;
use App\Models\MonitorResult;
use App\Models\MonitorRun;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

class PruneMonitorHistoryAction
{
    /**
     * Remove finalized runs older than the provided cutoff.
     *
     * @return array{runs: int, results: int}
     */
    public function __invoke(CarbonImmutable $cutoff, int $chunkSize = 500): array
    {
        $deletedRuns = 0;
        $deletedResults = 0;

        MonitorRun::query()
            ->whereIn('status', [
                MonitorRunStatus::Completed->value,
                MonitorRunStatus::Partial->value,
                MonitorRunStatus::Failed->value,
            ])
            ->whereNotNull('finished_at')
            ->where('finished_at', '<', $cutoff)
            ->chunkById($chunkSize, function (Collection $runs) use (&$deletedResults, &$deletedRuns): void {
                $runIds = $runs->modelKeys();

                $deletedResults += MonitorResult::query()
                    ->whereIn('monitor_run_id', $runIds)
                    ->count();

                $deletedRuns += MonitorRun::query()
                    ->whereKey($runIds)
                    ->delete();
            });

        return [
            'runs' => $deletedRuns,
            'results' => $deletedResults,
        ];
    }
}
