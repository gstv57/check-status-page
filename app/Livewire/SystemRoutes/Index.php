<?php

namespace App\Livewire\SystemRoutes;

use App\Models\System;
use App\Models\SystemRoute;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Rotas do sistema')]
class Index extends Component
{
    use AuthorizesRequests;

    public System $system;

    #[Url(as: 'scope')]
    public string $scope = 'active';

    /**
     * Bootstrap the page with the selected system.
     */
    public function mount(System $system): void
    {
        $this->authorize('viewAny', SystemRoute::class);

        $this->system = $system;
    }

    /**
     * Open the create route modal.
     */
    public function openCreateModal(): void
    {
        $this->authorize('create', SystemRoute::class);

        $this->dispatch('system-routes.form-modal.open', systemId: $this->system->id)->to(FormModal::class);
    }

    /**
     * Open the import routes modal.
     */
    public function openImportModal(): void
    {
        $this->authorize('import', SystemRoute::class);

        $this->dispatch('system-routes.import-modal.open', systemId: $this->system->id)->to(ImportModal::class);
    }

    /**
     * Open the edit route modal.
     */
    public function openEditModal(int $routeId): void
    {
        $route = SystemRoute::query()->findOrFail($routeId);

        $this->authorize('update', $route);

        $this->dispatch('system-routes.form-modal.open', routeId: $routeId, systemId: $this->system->id)->to(FormModal::class);
    }

    /**
     * Open the delete route modal.
     */
    public function openDeleteModal(int $routeId): void
    {
        $route = SystemRoute::query()->findOrFail($routeId);

        $this->authorize('delete', $route);

        $this->dispatch('system-routes.delete-modal.open', routeId: $routeId)->to(DeleteModal::class);
    }

    /**
     * Open the restore route modal.
     */
    public function openRestoreModal(int $routeId): void
    {
        $route = SystemRoute::onlyTrashed()->findOrFail($routeId);

        $this->authorize('restore', $route);

        $this->dispatch('system-routes.delete-modal.open', routeId: $routeId, operation: 'restore')->to(DeleteModal::class);
    }

    /**
     * Open the permanent removal modal.
     */
    public function openForceDeleteModal(int $routeId): void
    {
        $route = SystemRoute::onlyTrashed()->findOrFail($routeId);

        $this->authorize('forceDelete', $route);

        $this->dispatch('system-routes.delete-modal.open', routeId: $routeId, operation: 'force-delete')->to(DeleteModal::class);
    }

    /**
     * Switch between active records and trash.
     */
    public function setScope(string $scope): void
    {
        $this->scope = $scope === 'trashed' ? 'trashed' : 'active';
    }

    /**
     * Re-render the listing after a data change.
     */
    #[On('system-routes.saved')]
    #[On('system-routes.deleted')]
    #[On('system-routes.restored')]
    #[On('system-routes.force-deleted')]
    public function refreshList(): void
    {
        //
    }

    /**
     * Get the list of routes.
     */
    #[Computed]
    public function routes(): Collection
    {
        return SystemRoute::query()
            ->whereBelongsTo($this->system)
            ->when($this->scope === 'trashed', fn ($query) => $query->onlyTrashed())
            ->orderBy('name')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.system-routes.index');
    }
}
