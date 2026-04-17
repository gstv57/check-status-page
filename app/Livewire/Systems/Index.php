<?php

namespace App\Livewire\Systems;

use App\Models\System;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Sistemas')]
class Index extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    #[Url(as: 'scope')]
    public string $scope = 'active';

    #[Url(as: 'q')]
    public string $search = '';

    /** @var array<int, string> */
    public array $selectedIds = [];

    /**
     * Authorize access to the systems page.
     */
    public function mount(): void
    {
        $this->authorize('viewAny', System::class);
    }

    /**
     * Open the create system modal.
     */
    public function openCreateModal(): void
    {
        $this->authorize('create', System::class);

        $this->dispatch('systems.form-modal.open')->to(FormModal::class);
    }

    /**
     * Open the edit system modal.
     */
    public function openEditModal(int $systemId): void
    {
        $system = System::query()->findOrFail($systemId);

        $this->authorize('update', $system);

        $this->dispatch('systems.form-modal.open', systemId: $systemId)->to(FormModal::class);
    }

    /**
     * Open the delete system modal.
     */
    public function openDeleteModal(int $systemId): void
    {
        $system = System::query()->findOrFail($systemId);

        $this->authorize('delete', $system);

        $this->dispatch('systems.delete-modal.open', systemId: $systemId)->to(DeleteModal::class);
    }

    /**
     * Open the restore system modal.
     */
    public function openRestoreModal(int $systemId): void
    {
        $system = System::onlyTrashed()->findOrFail($systemId);

        $this->authorize('restore', $system);

        $this->dispatch('systems.delete-modal.open', systemId: $systemId, operation: 'restore')->to(DeleteModal::class);
    }

    /**
     * Open the permanent removal modal.
     */
    public function openForceDeleteModal(int $systemId): void
    {
        $system = System::onlyTrashed()->findOrFail($systemId);

        $this->authorize('forceDelete', $system);

        $this->dispatch('systems.delete-modal.open', systemId: $systemId, operation: 'force-delete')->to(DeleteModal::class);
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
     * Clear the active filters.
     */
    public function clearFilters(): void
    {
        $this->search = '';
        $this->resetListingState();
    }

    /**
     * Select all systems visible on the current page.
     */
    public function selectVisibleSystems(): void
    {
        $this->selectedIds = $this->systems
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
     * Archive the selected systems from the current page.
     */
    public function archiveSelected(): void
    {
        $systems = System::query()
            ->whereKey($this->selectedSystemIds())
            ->get();

        if ($systems->isEmpty()) {
            Flux::toast(variant: 'warning', text: 'Selecione pelo menos um sistema ativo.');
            $this->clearSelection();

            return;
        }

        $systems->each(fn (System $system) => $this->authorize('delete', $system));
        $systems->each->delete();

        $count = $systems->count();

        $this->resetListingState();

        Flux::toast(variant: 'success', text: "{$count} sistema(s) arquivado(s) com sucesso.");
    }

    /**
     * Restore the selected archived systems.
     */
    public function restoreSelected(): void
    {
        $systems = System::onlyTrashed()
            ->whereKey($this->selectedSystemIds())
            ->get();

        if ($systems->isEmpty()) {
            Flux::toast(variant: 'warning', text: 'Selecione pelo menos um sistema arquivado.');
            $this->clearSelection();

            return;
        }

        $systems->each(fn (System $system) => $this->authorize('restore', $system));
        $systems->each->restore();

        $count = $systems->count();

        $this->resetListingState();

        Flux::toast(variant: 'success', text: "{$count} sistema(s) restaurado(s) com sucesso.");
    }

    /**
     * Re-render the listing after a data change.
     */
    #[On('systems.saved')]
    #[On('systems.deleted')]
    #[On('systems.restored')]
    #[On('systems.force-deleted')]
    public function refreshList(): void
    {
        //
    }

    /**
     * Get the list of systems.
     */
    #[Computed]
    public function systems(): LengthAwarePaginator
    {
        $relationshipScope = $this->scope === 'trashed'
            ? fn ($query) => $query->onlyTrashed()
            : fn ($query) => $query;

        return System::query()
            ->when(
                $this->search !== '',
                fn ($query) => $query->where('name', 'like', '%'.trim($this->search).'%'),
            )
            ->when($this->scope === 'trashed', fn ($query) => $query->onlyTrashed())
            ->withCount([
                'routes as routes_count' => $relationshipScope,
                'entities as entities_count' => $relationshipScope,
            ])
            ->orderBy('name')
            ->paginate(10);
    }

    /**
     * Determine whether any filter is active.
     */
    #[Computed]
    public function hasActiveFilters(): bool
    {
        return $this->search !== '';
    }

    /**
     * Resolve the selected systems as integer IDs.
     *
     * @return array<int, int>
     */
    protected function selectedSystemIds(): array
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

    public function render(): View
    {
        return view('livewire.systems.index');
    }
}
