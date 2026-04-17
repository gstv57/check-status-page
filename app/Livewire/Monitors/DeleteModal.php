<?php

namespace App\Livewire\Monitors;

use App\Actions\Audits\RecordCustomAuditAction;
use App\Livewire\Support\BaseDeleteModal;
use App\Models\Monitor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;

class DeleteModal extends BaseDeleteModal
{
    public int $runsCount = 0;

    protected RecordCustomAuditAction $recordCustomAudit;

    /**
     * Bootstrap the modal dependencies.
     */
    public function boot(RecordCustomAuditAction $recordCustomAudit): void
    {
        $this->recordCustomAudit = $recordCustomAudit;
    }

    /**
     * Open the delete modal for a monitor.
     */
    #[On('monitors.delete-modal.open')]
    public function open(int $monitorId, string $operation = 'archive'): void
    {
        $monitor = Monitor::query()
            ->withTrashed()
            ->withCount('runs')
            ->findOrFail($monitorId);

        $this->authorizeOperation($monitor, $operation);

        $this->runsCount = $monitor->runs_count;

        $this->openDeleteModal($monitor->id, $monitor->name, $operation);
    }

    /**
     * Archive the selected monitor.
     */
    public function delete(): void
    {
        $monitor = Monitor::query()->findOrFail($this->deletingRecordId);

        $this->authorize('delete', $monitor);

        $monitor->delete();

        $this->dispatchSuccess('monitors.deleted', Index::class, 'Monitor arquivado com sucesso.');
    }

    /**
     * Restore the selected monitor.
     */
    public function restore(): void
    {
        $monitor = Monitor::onlyTrashed()->findOrFail($this->deletingRecordId);

        $this->authorize('restore', $monitor);

        $monitor->restore();

        $this->dispatchSuccess('monitors.restored', Index::class, 'Monitor restaurado com sucesso.');
    }

    /**
     * Permanently delete the selected monitor.
     */
    public function forceDelete(): void
    {
        $monitor = Monitor::onlyTrashed()->findOrFail($this->deletingRecordId);

        $this->authorize('forceDelete', $monitor);

        DB::transaction(function () use ($monitor): void {
            ($this->recordCustomAudit)($monitor, 'force_deleted');
            $monitor->forceDelete();
        });

        $this->dispatchSuccess('monitors.force-deleted', Index::class, 'Monitor excluído permanentemente.');
    }

    /**
     * Reset resource-specific deletion details.
     */
    protected function resetDeletionDetails(): void
    {
        $this->runsCount = 0;
    }

    /**
     * Authorize the requested delete flow for the given monitor.
     */
    protected function authorizeOperation(Monitor $monitor, string $operation): void
    {
        match ($operation) {
            'restore' => $this->authorize('restore', $monitor),
            'force-delete' => $this->authorize('forceDelete', $monitor),
            default => $this->authorize('delete', $monitor),
        };
    }

    public function render(): View
    {
        return view('livewire.monitors.delete-modal');
    }
}
