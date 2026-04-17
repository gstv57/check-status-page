<?php

namespace App\Livewire\Entities;

use App\Actions\Audits\RecordCustomAuditAction;
use App\Livewire\Support\BaseDeleteModal;
use App\Models\Entity;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;

class DeleteModal extends BaseDeleteModal
{
    public int $monitorsCount = 0;

    public string $systemName = '';

    public string $url = '';

    protected RecordCustomAuditAction $recordCustomAudit;

    /**
     * Bootstrap the modal dependencies.
     */
    public function boot(RecordCustomAuditAction $recordCustomAudit): void
    {
        $this->recordCustomAudit = $recordCustomAudit;
    }

    /**
     * Open the modal for deleting an entity.
     */
    #[On('entities.delete-modal.open')]
    public function open(int $entityId, string $operation = 'archive'): void
    {
        $monitorsScope = $operation === 'archive'
            ? fn ($query) => $query
            : fn ($query) => $query->onlyTrashed();

        $entity = Entity::query()
            ->withTrashed()
            ->with('system:id,name')
            ->withCount(['monitors as monitors_count' => $monitorsScope])
            ->findOrFail($entityId);

        $this->authorizeOperation($entity, $operation);

        $this->monitorsCount = $entity->monitors_count;
        $this->systemName = $entity->system->name;
        $this->url = $entity->url;

        $this->openDeleteModal($entity->id, $entity->name, $operation);
    }

    /**
     * Archive the selected entity.
     */
    public function delete(): void
    {
        $entity = Entity::query()->findOrFail($this->deletingRecordId);
        $entityName = $this->recordLabel;

        $this->authorize('delete', $entity);

        $entity->delete();

        $this->dispatchSuccess('entities.deleted', Index::class, "Entidade {$entityName} arquivada com sucesso.");
    }

    /**
     * Restore the selected entity.
     */
    public function restore(): void
    {
        $entity = Entity::onlyTrashed()->findOrFail($this->deletingRecordId);
        $entityName = $this->recordLabel;

        $this->authorize('restore', $entity);

        $entity->restore();

        $this->dispatchSuccess('entities.restored', Index::class, "Entidade {$entityName} restaurada com sucesso.");
    }

    /**
     * Permanently delete the selected entity.
     */
    public function forceDelete(): void
    {
        $entity = Entity::onlyTrashed()->findOrFail($this->deletingRecordId);
        $entityName = $this->recordLabel;

        $this->authorize('forceDelete', $entity);

        DB::transaction(function () use ($entity): void {
            ($this->recordCustomAudit)($entity, 'force_deleted');
            $entity->forceDelete();
        });

        $this->dispatchSuccess('entities.force-deleted', Index::class, "Entidade {$entityName} excluída permanentemente.");
    }

    /**
     * Reset resource-specific deletion details.
     */
    protected function resetDeletionDetails(): void
    {
        $this->monitorsCount = 0;
        $this->systemName = '';
        $this->url = '';
    }

    /**
     * Authorize the requested delete flow for the given entity.
     */
    protected function authorizeOperation(Entity $entity, string $operation): void
    {
        match ($operation) {
            'restore' => $this->authorize('restore', $entity),
            'force-delete' => $this->authorize('forceDelete', $entity),
            default => $this->authorize('delete', $entity),
        };
    }

    public function render(): View
    {
        return view('livewire.entities.delete-modal');
    }
}
