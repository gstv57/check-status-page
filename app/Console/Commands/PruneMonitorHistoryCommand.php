<?php

namespace App\Console\Commands;

use App\Actions\Monitors\PruneMonitorHistoryAction;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('monitoring:prune-history {--days=} {--chunk=}')]
#[Description('Remove execuções finalizadas antigas do histórico operacional')]
class PruneMonitorHistoryCommand extends Command
{
    public function __construct(
        private readonly PruneMonitorHistoryAction $pruneMonitorHistory,
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $retentionDays = (int) ($this->option('days') ?: config('monitoring.history_retention_days'));
        $chunkSize = (int) ($this->option('chunk') ?: config('monitoring.history_prune_chunk_size'));

        if ($retentionDays < 1) {
            $this->warn('A retenção do histórico está desativada.');

            return self::SUCCESS;
        }

        if ($chunkSize < 1) {
            $this->error('O tamanho do lote precisa ser maior que zero.');

            return self::FAILURE;
        }

        $cutoff = CarbonImmutable::now()->subDays($retentionDays);
        $summary = ($this->pruneMonitorHistory)($cutoff, $chunkSize);

        $this->info(sprintf(
            '%d execução(ões) e %d resultado(s) removidos.',
            $summary['runs'],
            $summary['results'],
        ));

        return self::SUCCESS;
    }
}
