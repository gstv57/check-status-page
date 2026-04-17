<?php

namespace App\Livewire\Monitors;

use App\Enums\MonitorRunStatus;
use App\Jobs\StartMonitorRunJob;
use App\Models\Entity;
use App\Models\Monitor;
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

#[Title('Monitoramentos')]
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

    #[Url(as: 'entity')]
    public string $entityId = '';

    /** @var array<int, string> */
    public array $selectedIds = [];

    /**
     * Authorize access to the monitors page.
     */
    public function mount(): void
    {
        $this->authorize('viewAny', Monitor::class);
    }

    /**
     * Open the create monitor modal.
     */
    public function openCreateModal(): void
    {
        $this->authorize('create', Monitor::class);

        $this->dispatch('monitors.form-modal.open')->to(FormModal::class);
    }

    /**
     * Open the edit monitor modal.
     */
    public function openEditModal(int $monitorId): void
    {
        $monitor = Monitor::query()->findOrFail($monitorId);

        $this->authorize('update', $monitor);

        $this->dispatch('monitors.form-modal.open', monitorId: $monitorId)->to(FormModal::class);
    }

    /**
     * Open the delete monitor modal.
     */
    public function openDeleteModal(int $monitorId): void
    {
        $monitor = Monitor::query()->findOrFail($monitorId);

        $this->authorize('delete', $monitor);

        $this->dispatch('monitors.delete-modal.open', monitorId: $monitorId)->to(DeleteModal::class);
    }

    /**
     * Open the restore monitor modal.
     */
    public function openRestoreModal(int $monitorId): void
    {
        $monitor = Monitor::onlyTrashed()->findOrFail($monitorId);

        $this->authorize('restore', $monitor);

        $this->dispatch('monitors.delete-modal.open', monitorId: $monitorId, operation: 'restore')->to(DeleteModal::class);
    }

    /**
     * Open the permanent removal modal.
     */
    public function openForceDeleteModal(int $monitorId): void
    {
        $monitor = Monitor::onlyTrashed()->findOrFail($monitorId);

        $this->authorize('forceDelete', $monitor);

        $this->dispatch('monitors.delete-modal.open', monitorId: $monitorId, operation: 'force-delete')->to(DeleteModal::class);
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
        if (
            $this->entityId !== ''
            && ! $this->filterEntities->contains('id', (int) $this->entityId)
        ) {
            $this->entityId = '';
        }

        $this->resetListingState();
    }

    /**
     * Reset pagination when the entity filter changes.
     */
    public function updatedEntityId(): void
    {
        $this->resetListingState();
    }

    /**
     * Clear the active filters.
     */
    public function clearFilters(): void
    {
        $this->reset('search', 'systemId', 'entityId');
        $this->resetListingState();
    }

    /**
     * Select all monitors visible on the current page.
     */
    public function selectVisibleMonitors(): void
    {
        $this->selectedIds = $this->monitors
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
     * Archive the selected monitors from the current page.
     */
    public function archiveSelected(): void
    {
        $monitors = Monitor::query()
            ->accessibleBy($this->currentUser())
            ->whereKey($this->selectedMonitorIds())
            ->get();

        if ($monitors->isEmpty()) {
            Flux::toast(variant: 'warning', text: 'Selecione pelo menos um monitor ativo.');
            $this->clearSelection();

            return;
        }

        $monitors->each(fn (Monitor $monitor) => $this->authorize('delete', $monitor));
        $monitors->each->delete();

        $count = $monitors->count();

        $this->resetListingState();

        Flux::toast(variant: 'success', text: "{$count} monitor(es) arquivado(s) com sucesso.");
    }

    /**
     * Restore the selected archived monitors.
     */
    public function restoreSelected(): void
    {
        $monitors = Monitor::onlyTrashed()
            ->accessibleBy($this->currentUser())
            ->whereKey($this->selectedMonitorIds())
            ->get();

        if ($monitors->isEmpty()) {
            Flux::toast(variant: 'warning', text: 'Selecione pelo menos um monitor arquivado.');
            $this->clearSelection();

            return;
        }

        $monitors->each(fn (Monitor $monitor) => $this->authorize('restore', $monitor));
        $monitors->each->restore();

        $count = $monitors->count();

        $this->resetListingState();

        Flux::toast(variant: 'success', text: "{$count} monitor(es) restaurado(s) com sucesso.");
    }

    /**
     * Dispatch a manual execution for the monitor.
     */
    public function runNow(int $monitorId): void
    {
        $monitor = Monitor::query()
            ->with('latestRun')
            ->findOrFail($monitorId);

        $this->authorize('run', $monitor);

        if ($monitor->latestRun?->status === MonitorRunStatus::Running) {
            Flux::toast(variant: 'warning', text: 'Este monitor já possui uma execução em andamento.');

            return;
        }

        StartMonitorRunJob::dispatch($monitor->id);

        Flux::toast(variant: 'success', text: 'Execução enfileirada com sucesso.');
    }

    /**
     * Re-render the listing after a data change.
     */
    #[On('monitors.saved')]
    #[On('monitors.deleted')]
    #[On('monitors.restored')]
    #[On('monitors.force-deleted')]
    public function refreshList(): void
    {
        //
    }

    /**
     * Get the available entities.
     */
    #[Computed]
    public function entities(): Collection
    {
        return Entity::query()
            ->accessibleBy($this->currentUser())
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Get the available systems for filtering.
     */
    #[Computed]
    public function systems(): Collection
    {
        return System::query()
            ->whereHas('entities', fn ($query) => $query->accessibleBy($this->currentUser()))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Get the entities available for filtering.
     */
    #[Computed]
    public function filterEntities(): Collection
    {
        return Entity::query()
            ->accessibleBy($this->currentUser())
            ->when($this->systemId !== '', fn ($query) => $query->where('system_id', (int) $this->systemId))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Get the list of monitors.
     */
    #[Computed]
    public function monitors(): LengthAwarePaginator
    {
        return Monitor::query()
            ->accessibleBy($this->currentUser())
            ->when(
                $this->search !== '',
                function ($query): void {
                    $term = '%'.trim($this->search).'%';

                    $query->where(function ($nestedQuery) use ($term): void {
                        $nestedQuery
                            ->where('name', 'like', $term)
                            ->orWhereHas('entity', fn ($entityQuery) => $entityQuery->where('name', 'like', $term));
                    });
                },
            )
            ->when(
                $this->systemId !== '',
                fn ($query) => $query->whereHas('entity', fn ($entityQuery) => $entityQuery->where('system_id', (int) $this->systemId)),
            )
            ->when($this->entityId !== '', fn ($query) => $query->where('entity_id', (int) $this->entityId))
            ->when($this->scope === 'trashed', fn ($query) => $query->onlyTrashed())
            ->with([
                'entity:id,system_id,name,url',
                'entity.system:id,name',
                'latestRun',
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
        return $this->search !== ''
            || $this->systemId !== ''
            || $this->entityId !== '';
    }

    /**
     * Resolve the selected monitors as integer IDs.
     *
     * @return array<int, int>
     */
    protected function selectedMonitorIds(): array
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
        return view('livewire.monitors.index');
    }
}
