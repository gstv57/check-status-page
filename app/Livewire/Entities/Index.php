<?php

namespace App\Livewire\Entities;

use App\Models\Entity;
use App\Models\System;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Entidades')]
class Index extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    #[Url(as: 'scope')]
    public string $scope = 'active';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'system')]
    public string $systemId = '';

    /** @var array<int, string> */
    public array $selectedIds = [];

    /**
     * Authorize access to the entities page.
     */
    public function mount(): void
    {
        $this->authorize('viewAny', Entity::class);
    }

    /**
     * Open the create entity modal.
     */
    public function openCreateModal(): void
    {
        $this->authorize('create', Entity::class);

        $this->dispatch('entities.form-modal.open')->to(FormModal::class);
    }

    /**
     * Open the edit entity modal.
     */
    public function openEditModal(int $entityId): void
    {
        $entity = Entity::query()->findOrFail($entityId);

        $this->authorize('update', $entity);

        $this->dispatch('entities.form-modal.open', entityId: $entityId)->to(FormModal::class);
    }

    /**
     * Open the delete entity modal.
     */
    public function openDeleteModal(int $entityId): void
    {
        $entity = Entity::query()->findOrFail($entityId);

        $this->authorize('delete', $entity);

        $this->dispatch('entities.delete-modal.open', entityId: $entityId)->to(DeleteModal::class);
    }

    /**
     * Open the restore entity modal.
     */
    public function openRestoreModal(int $entityId): void
    {
        $entity = Entity::onlyTrashed()->findOrFail($entityId);

        $this->authorize('restore', $entity);

        $this->dispatch('entities.delete-modal.open', entityId: $entityId, operation: 'restore')->to(DeleteModal::class);
    }

    /**
     * Open the permanent removal modal.
     */
    public function openForceDeleteModal(int $entityId): void
    {
        $entity = Entity::onlyTrashed()->findOrFail($entityId);

        $this->authorize('forceDelete', $entity);

        $this->dispatch('entities.delete-modal.open', entityId: $entityId, operation: 'force-delete')->to(DeleteModal::class);
    }

    /**
     * Switch between active records and trash.
     */
    public function setScope(string $scope): void
    {
        $this->scope = $scope === 'trashed' ? 'trashed' : 'active';
        $this->resetListingState();
    }

    /**
     * Reset pagination when the search changes.
     */
    public function updatedSearch(): void
    {
        $this->resetListingState();
    }

    /**
     * Reset pagination when the system filter changes.
     */
    public function updatedSystemId(): void
    {
        $this->resetListingState();
    }

    /**
     * Clear the active filters.
     */
    public function clearFilters(): void
    {
        $this->reset('search', 'systemId');
        $this->resetListingState();
    }

    /**
     * Select all entities visible on the current page.
     */
    public function selectVisibleEntities(): void
    {
        $this->selectedIds = $this->entities
            ->getCollection()
            ->pluck('id')
            ->map(fn (int $id): string => (string) $id)
            ->all();
    }

    /**
     * Clear the current bulk selection.
     */
    public function clearSelection(): void
    {
        $this->selectedIds = [];
    }

    /**
     * Archive the selected entities from the current page.
     */
    public function archiveSelected(): void
    {
        $entities = Entity::query()
            ->accessibleBy($this->currentUser())
            ->whereKey($this->selectedEntityIds())
            ->get();

        if ($entities->isEmpty()) {
            Flux::toast(variant: 'warning', text: 'Selecione pelo menos uma entidade ativa.');
            $this->clearSelection();

            return;
        }

        $entities->each(fn (Entity $entity) => $this->authorize('delete', $entity));
        $entities->each->delete();

        $count = $entities->count();

        $this->resetListingState();

        Flux::toast(variant: 'success', text: "{$count} entidade(s) arquivada(s) com sucesso.");
    }

    /**
     * Restore the selected archived entities.
     */
    public function restoreSelected(): void
    {
        $entities = Entity::onlyTrashed()
            ->accessibleBy($this->currentUser())
            ->whereKey($this->selectedEntityIds())
            ->get();

        if ($entities->isEmpty()) {
            Flux::toast(variant: 'warning', text: 'Selecione pelo menos uma entidade arquivada.');
            $this->clearSelection();

            return;
        }

        $entities->each(fn (Entity $entity) => $this->authorize('restore', $entity));
        $entities->each->restore();

        $count = $entities->count();

        $this->resetListingState();

        Flux::toast(variant: 'success', text: "{$count} entidade(s) restaurada(s) com sucesso.");
    }

    /**
     * Re-render the listing after a data change.
     */
    #[On('entities.saved')]
    #[On('entities.deleted')]
    #[On('entities.restored')]
    #[On('entities.force-deleted')]
    public function refreshList(): void
    {
        //
    }

    /**
     * Get the available systems.
     */
    #[Computed]
    public function systems(): Collection
    {
        return System::query()
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Get the list of entities.
     */
    #[Computed]
    public function entities(): LengthAwarePaginator
    {
        return Entity::query()
            ->with('system:id,name')
            ->accessibleBy($this->currentUser())
            ->when(
                $this->search !== '',
                function ($query): void {
                    $term = '%'.trim($this->search).'%';

                    $query->where(function ($nestedQuery) use ($term): void {
                        $nestedQuery
                            ->where('name', 'like', $term)
                            ->orWhere('url', 'like', $term)
                            ->orWhereHas('system', fn ($systemQuery) => $systemQuery->where('name', 'like', $term));
                    });
                },
            )
            ->when($this->systemId !== '', fn ($query) => $query->where('system_id', (int) $this->systemId))
            ->when($this->scope === 'trashed', fn ($query) => $query->onlyTrashed())
            ->orderBy('name')
            ->paginate(10);
    }

    /**
     * Determine whether any filter is active.
     */
    #[Computed]
    public function hasActiveFilters(): bool
    {
        return $this->search !== '' || $this->systemId !== '';
    }

    /**
     * Resolve the selected entities as integer IDs.
     *
     * @return array<int, int>
     */
    protected function selectedEntityIds(): array
    {
        return collect($this->selectedIds)
            ->map(fn (string|int $id): int => (int) $id)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Reset page state after a filter or bulk action change.
     */
    protected function resetListingState(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    /**
     * Get the authenticated user.
     */
    protected function currentUser(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    public function render(): View
    {
        return view('livewire.entities.index');
    }
}
