<?php

namespace App\Livewire\SystemRoutes;

use App\Actions\Audits\RecordCustomAuditAction;
use App\Livewire\Support\BaseDeleteModal;
use App\Models\SystemRoute;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;

class DeleteModal extends BaseDeleteModal
{
    public int $monitorsCount = 0;

    public string $path = '';

    public string $systemName = '';

    protected RecordCustomAuditAction $recordCustomAudit;

    /**
     * Bootstrap the modal dependencies.
     */
    public function boot(RecordCustomAuditAction $recordCustomAudit): void
    {
        $this->recordCustomAudit = $recordCustomAudit;
    }

    /**
     * Open the modal for deleting a route.
     */
    #[On('system-routes.delete-modal.open')]
    public function open(int $routeId, string $operation = 'archive'): void
    {
        $monitorsScope = $operation === 'archive'
            ? fn ($query) => $query
            : fn ($query) => $query->withTrashed();

        $route = SystemRoute::query()
            ->withTrashed()
            ->with('system:id,name')
            ->withCount(['monitors as monitors_count' => $monitorsScope])
            ->findOrFail($routeId);

        $this->authorizeOperation($route, $operation);

        $this->monitorsCount = $route->monitors_count;
        $this->systemName = $route->system->name;
        $this->path = $route->path;

        $this->openDeleteModal($route->id, $route->name, $operation);
    }

    /**
     * Archive the selected route.
     */
    public function delete(): void
    {
        $route = SystemRoute::query()
            ->withCount('monitors')
            ->findOrFail($this->deletingRecordId);

        $this->authorize('delete', $route);

        if ($route->monitors_count > 0) {
            Flux::toast(
                variant: 'warning',
                text: 'Esta rota está vinculada a monitoramentos. Remova o vínculo antes de arquivá-la.',
            );

            $this->monitorsCount = $route->monitors_count;

            return;
        }

        $routeName = $this->recordLabel;

        $route->delete();

        $this->dispatchSuccess('system-routes.deleted', Index::class, "Rota {$routeName} arquivada com sucesso.");
    }

    /**
     * Restore the selected route.
     */
    public function restore(): void
    {
        $route = SystemRoute::onlyTrashed()->findOrFail($this->deletingRecordId);
        $routeName = $this->recordLabel;

        $this->authorize('restore', $route);

        $route->restore();

        $this->dispatchSuccess('system-routes.restored', Index::class, "Rota {$routeName} restaurada com sucesso.");
    }

    /**
     * Permanently delete the selected route.
     */
    public function forceDelete(): void
    {
        $route = SystemRoute::onlyTrashed()->findOrFail($this->deletingRecordId);
        $routeName = $this->recordLabel;

        $this->authorize('forceDelete', $route);

        DB::transaction(function () use ($route): void {
            ($this->recordCustomAudit)($route, 'force_deleted');
            $route->forceDelete();
        });

        $this->dispatchSuccess('system-routes.force-deleted', Index::class, "Rota {$routeName} excluída permanentemente.");
    }

    /**
     * Reset resource-specific deletion details.
     */
    protected function resetDeletionDetails(): void
    {
        $this->monitorsCount = 0;
        $this->systemName = '';
        $this->path = '';
    }

    /**
     * Authorize the requested delete flow for the given route.
     */
    protected function authorizeOperation(SystemRoute $route, string $operation): void
    {
        match ($operation) {
            'restore' => $this->authorize('restore', $route),
            'force-delete' => $this->authorize('forceDelete', $route),
            default => $this->authorize('delete', $route),
        };
    }

    public function render(): View
    {
        return view('livewire.system-routes.delete-modal');
    }
}
