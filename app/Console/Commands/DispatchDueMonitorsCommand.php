<?php

namespace App\Console\Commands;

use App\Enums\MonitorRunStatus;
use App\Jobs\StartMonitorRunJob;
use App\Models\Monitor;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class DispatchDueMonitorsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'monitors:dispatch-due';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch recurring monitor runs that are due';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dispatchedCount = 0;

        Monitor::query()
            ->dueRecurring(CarbonImmutable::now())
            ->whereDoesntHave('runs', function ($query): void {
                $query->whereIn('status', [
                    MonitorRunStatus::Pending->value,
                    MonitorRunStatus::Running->value,
                ]);
            })
            ->orderBy('next_run_at')
            ->chunkById(100, function ($monitors) use (&$dispatchedCount): void {
                foreach ($monitors as $monitor) {
                    StartMonitorRunJob::dispatch($monitor->id);
                    $dispatchedCount++;
                }
            });

        $this->info(sprintf('%d monitor(es) enfileirado(s).', $dispatchedCount));

        return self::SUCCESS;
    }
}
