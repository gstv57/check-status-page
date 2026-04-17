<?php

namespace App\Livewire\Systems;

use App\Actions\Audits\RecordCustomAuditAction;
use App\Livewire\Support\BaseDeleteModal;
use App\Models\System;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;

class DeleteModal extends BaseDeleteModal
{
    public int $entitiesCount = 0;

    public int $routesCount = 0;

    protected RecordCustomAuditAction $recordCustomAudit;

    /**
     * Bootstrap the modal dependencies.
     */
    public function boot(RecordCustomAuditAction $recordCustomAudit): void
    {
        $this->recordCustomAudit = $recordCustomAudit;
    }

    /**
     * Open the modal for deleting a system.
     */
    #[On('systems.delete-modal.open')]
    public function open(int $systemId, string $operation = 'archive'): void
    {
        $relationshipScope = $operation === 'archive'
            ? fn ($query) => $query
            : fn ($query) => $query->onlyTrashed();

        $system = System::query()
            ->withTrashed()
            ->withCount([
                'routes as routes_count' => $relationshipScope,
                'entities as entities_count' => $relationshipScope,
            ])
            ->findOrFail($systemId);

        $this->authorizeOperation($system, $operation);

        $this->routesCount = $system->routes_count;
        $this->entitiesCount = $system->entities_count;

        $this->openDeleteModal($system->id, $system->name, $operation);
    }

    /**
     * Archive the selected system.
     */
    public function delete(): void
    {
        $system = System::query()->findOrFail($this->deletingRecordId);
        $systemName = $this->recordLabel;

        $this->authorize('delete', $system);

        $system->delete();

        $this->dispatchSuccess('systems.deleted', Index::class, "Sistema {$systemName} arquivado com sucesso.");
    }

    /**
     * Restore the selected system.
     */
    public function restore(): void
    {
        $system = System::onlyTrashed()->findOrFail($this->deletingRecordId);
        $systemName = $this->recordLabel;

        $this->authorize('restore', $system);

        $system->restore();

        $this->dispatchSuccess('systems.restored', Index::class, "Sistema {$systemName} restaurado com sucesso.");
    }

    /**
     * Permanently delete the selected system.
     */
    public function forceDelete(): void
    {
        $system = System::onlyTrashed()->findOrFail($this->deletingRecordId);
        $systemName = $this->recordLabel;

        $this->authorize('forceDelete', $system);

        DB::transaction(function () use ($system): void {
            ($this->recordCustomAudit)($system, 'force_deleted');
            $system->forceDelete();
        });

        $this->dispatchSuccess('systems.force-deleted', Index::class, "Sistema {$systemName} excluído permanentemente.");
    }

    /**
     * Reset resource-specific deletion details.
     */
    protected function resetDeletionDetails(): void
    {
        $this->routesCount = 0;
        $this->entitiesCount = 0;
    }

    /**
     * Authorize the requested delete flow for the given system.
     */
    protected function authorizeOperation(System $system, string $operation): void
    {
        match ($operation) {
            'restore' => $this->authorize('restore', $system),
            'force-delete' => $this->authorize('forceDelete', $system),
            default => $this->authorize('delete', $system),
        };
    }

    public function render(): View
    {
        return view('livewire.systems.delete-modal');
    }
}
