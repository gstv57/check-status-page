<?php

namespace App\Jobs;

use App\Actions\Monitors\StartMonitorRunAction;
use App\Models\Monitor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class StartMonitorRunJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly int $monitorId,
    ) {}

    /**
     * Prevent concurrent runs for the same monitor.
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping(sprintf('monitor:%d', $this->monitorId)))->dontRelease(),
        ];
    }

    /**
     * Execute the job.
     */
    public function handle(StartMonitorRunAction $startMonitorRun): void
    {
        $monitor = Monitor::query()->findOrFail($this->monitorId);

        $startMonitorRun($monitor);
    }
}
