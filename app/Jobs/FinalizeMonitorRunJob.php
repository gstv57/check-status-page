<?php

namespace App\Jobs;

use App\Actions\Monitors\FinalizeMonitorRunAction;
use App\Models\MonitorRun;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class FinalizeMonitorRunJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly int $monitorRunId,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(FinalizeMonitorRunAction $finalizeMonitorRun): void
    {
        $run = MonitorRun::query()->findOrFail($this->monitorRunId);

        $finalizeMonitorRun($run);
    }
}
