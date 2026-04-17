<?php

namespace App\Livewire\Systems;

use App\Actions\SystemRoutes\BuildRoutesManifestAction;
use App\Enums\MonitorRunStatus;
use App\Enums\PermissionName;
use App\Jobs\StartMonitorRunJob;
use App\Livewire\Entities\DeleteModal as EntityDeleteModal;
use App\Livewire\Entities\FormModal as EntityFormModal;
use App\Livewire\Monitors\DeleteModal as MonitorDeleteModal;
use App\Livewire\Monitors\FormModal as MonitorFormModal;
use App\Livewire\SystemRoutes\DeleteModal as SystemRouteDeleteModal;
use App\Livewire\SystemRoutes\FormModal as SystemRouteFormModal;
use App\Livewire\SystemRoutes\ImportModal as SystemRouteImportModal;
use App\Support\Audits\AuditPresenter;
use App\Models\Entity;
use App\Models\Monitor;
use App\Models\MonitorRun;
use App\Models\System;
use App\Models\SystemRoute;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use OwenIt\Auditing\Models\Audit;

#[Title('Detalhe do sistema')]
class Show extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public System $system;

    #[Url(as: 'tab')]
    public string $tab = 'routes';

    #[Url(as: 'scope')]
    public string $scope = 'active';

    #[Url(as: 'routes_q')]
    public string $routeSearch = '';

    /** @var array<int, string> */
    public array $selectedRouteIds = [];

    protected BuildRoutesManifestAction $buildRoutesManifest;

    /**
     * Authorize access to the system detail page.
     */
    public function mount(System $system): void
    {
        $this->authorize('view', $system);

        $this->system = $system;
        $this->scope = $this->scope === 'trashed' ? 'trashed' : 'active';

        $this->normalizeTab();
    }

    /**
     * Bootstrap the component dependencies.
     */
    public function boot(BuildRoutesManifestAction $buildRoutesManifest): void
    {
        $this->buildRoutesManifest = $buildRoutesManifest;
    }

    /**
     * Switch the current system detail tab.
     */
    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->clearRouteSelection();
        $this->resetPage();

        $this->normalizeTab();
    }

    /**
     * Switch between active records and trash.
     */
    public function setScope(string $scope): void
    {
        $this->scope = $scope === 'trashed' ? 'trashed' : 'active';
        $this->clearRouteSelection();
        $this->resetPage();
    }

    /**
     * Reset pagination when the route search changes.
     */
    public function updatedRouteSearch(): void
    {
        $this->clearRouteSelection();
        $this->resetPage();
    }

    /**
     * Open the system edit modal.
     */
    public function openEditSystemModal(): void
    {
        $this->authorize('update', $this->system);

        $this->dispatch('systems.form-modal.open', systemId: $this->system->id)->to(FormModal::class);
    }

    /**
     * Open the create route modal.
     */
    public function openCreateRouteModal(): void
    {
        $this->authorize('create', SystemRoute::class);

        $this->dispatch('system-routes.form-modal.open', systemId: $this->system->id)->to(SystemRouteFormModal::class);
    }

    /**
     * Open the import routes modal.
     */
    public function openImportRoutesModal(): void
    {
        $this->authorize('import', SystemRoute::class);

        $this->dispatch('system-routes.import-modal.open', systemId: $this->system->id)->to(SystemRouteImportModal::class);
    }

    /**
     * Open the edit route modal.
     */
    public function openEditRouteModal(int $routeId): void
    {
        $route = $this->routeQuery()->findOrFail($routeId);

        $this->authorize('update', $route);

        $this->dispatch('system-routes.form-modal.open', routeId: $routeId, systemId: $this->system->id)->to(SystemRouteFormModal::class);
    }

    /**
     * Open the delete route modal.
     */
    public function openDeleteRouteModal(int $routeId): void
    {
        $route = $this->routeQuery()->findOrFail($routeId);

        $this->authorize('delete', $route);

        $this->dispatch('system-routes.delete-modal.open', routeId: $routeId)->to(SystemRouteDeleteModal::class);
    }

    /**
     * Open the restore route modal.
     */
    public function openRestoreRouteModal(int $routeId): void
    {
        $route = $this->routeQuery(withTrashed: true)->onlyTrashed()->findOrFail($routeId);

        $this->authorize('restore', $route);

        $this->dispatch('system-routes.delete-modal.open', routeId: $routeId, operation: 'restore')->to(SystemRouteDeleteModal::class);
    }

    /**
     * Open the permanent route removal modal.
     */
    public function openForceDeleteRouteModal(int $routeId): void
    {
        $route = $this->routeQuery(withTrashed: true)->onlyTrashed()->findOrFail($routeId);

        $this->authorize('forceDelete', $route);

        $this->dispatch('system-routes.delete-modal.open', routeId: $routeId, operation: 'force-delete')->to(SystemRouteDeleteModal::class);
    }

    /**
     * Open the create entity modal.
     */
    public function openCreateEntityModal(): void
    {
        $this->authorize('create', Entity::class);

        $this->dispatch('entities.form-modal.open', systemId: $this->system->id)->to(EntityFormModal::class);
    }

    /**
     * Open the edit entity modal.
     */
    public function openEditEntityModal(int $entityId): void
    {
        $entity = $this->entityQuery()->findOrFail($entityId);

        $this->authorize('update', $entity);

        $this->dispatch('entities.form-modal.open', entityId: $entityId, systemId: $this->system->id)->to(EntityFormModal::class);
    }

    /**
     * Open the delete entity modal.
     */
    public function openDeleteEntityModal(int $entityId): void
    {
        $entity = $this->entityQuery()->findOrFail($entityId);

        $this->authorize('delete', $entity);

        $this->dispatch('entities.delete-modal.open', entityId: $entityId)->to(EntityDeleteModal::class);
    }

    /**
     * Open the restore entity modal.
     */
    public function openRestoreEntityModal(int $entityId): void
    {
        $entity = $this->entityQuery(withTrashed: true)->onlyTrashed()->findOrFail($entityId);

        $this->authorize('restore', $entity);

        $this->dispatch('entities.delete-modal.open', entityId: $entityId, operation: 'restore')->to(EntityDeleteModal::class);
    }

    /**
     * Open the permanent entity removal modal.
     */
    public function openForceDeleteEntityModal(int $entityId): void
    {
        $entity = $this->entityQuery(withTrashed: true)->onlyTrashed()->findOrFail($entityId);

        $this->authorize('forceDelete', $entity);

        $this->dispatch('entities.delete-modal.open', entityId: $entityId, operation: 'force-delete')->to(EntityDeleteModal::class);
    }

    /**
     * Open the create monitor modal.
     */
    public function openCreateMonitorModal(): void
    {
        $this->authorize('create', Monitor::class);

        $this->dispatch('monitors.form-modal.open', systemId: $this->system->id)->to(MonitorFormModal::class);
    }

    /**
     * Open the edit monitor modal.
     */
    public function openEditMonitorModal(int $monitorId): void
    {
        $monitor = $this->monitorQuery()->findOrFail($monitorId);

        $this->authorize('update', $monitor);

        $this->dispatch('monitors.form-modal.open', monitorId: $monitorId, systemId: $this->system->id)->to(MonitorFormModal::class);
    }

    /**
     * Open the delete monitor modal.
     */
    public function openDeleteMonitorModal(int $monitorId): void
    {
        $monitor = $this->monitorQuery()->findOrFail($monitorId);

        $this->authorize('delete', $monitor);

        $this->dispatch('monitors.delete-modal.open', monitorId: $monitorId)->to(MonitorDeleteModal::class);
    }

    /**
     * Open the restore monitor modal.
     */
    public function openRestoreMonitorModal(int $monitorId): void
    {
        $monitor = $this->monitorQuery(withTrashed: true)->onlyTrashed()->findOrFail($monitorId);

        $this->authorize('restore', $monitor);

        $this->dispatch('monitors.delete-modal.open', monitorId: $monitorId, operation: 'restore')->to(MonitorDeleteModal::class);
    }

    /**
     * Open the permanent monitor removal modal.
     */
    public function openForceDeleteMonitorModal(int $monitorId): void
    {
        $monitor = $this->monitorQuery(withTrashed: true)->onlyTrashed()->findOrFail($monitorId);

        $this->authorize('forceDelete', $monitor);

        $this->dispatch('monitors.delete-modal.open', monitorId: $monitorId, operation: 'force-delete')->to(MonitorDeleteModal::class);
    }

    /**
     * Dispatch a manual execution for the selected monitor.
     */
    public function runNow(int $monitorId): void
    {
        $monitor = $this->monitorQuery()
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
     * Select all routes visible on the current page.
     */
    public function selectVisibleRoutes(): void
    {
        $this->selectedRouteIds = $this->routes
            ->getCollection()
            ->pluck('id')
            ->map(fn (int $id): string => (string) $id)
            ->all();
    }

    /**
     * Clear the current route bulk selection.
     */
    public function clearRouteSelection(): void
    {
        $this->selectedRouteIds = [];
    }

    /**
     * Archive the selected routes from the current page.
     */
    public function archiveSelectedRoutes(): void
    {
        $routes = $this->routeListingQuery()
            ->whereKey($this->selectedRouteIdValues())
            ->get();

        if ($routes->isEmpty()) {
            Flux::toast(variant: 'warning', text: 'Selecione pelo menos uma rota ativa.');
            $this->clearRouteSelection();

            return;
        }

        $routes->each(fn (SystemRoute $route) => $this->authorize('delete', $route));
        $routes->each->delete();

        $count = $routes->count();

        $this->clearRouteSelection();
        $this->resetPage();

        Flux::toast(variant: 'success', text: "{$count} rota(s) arquivada(s) com sucesso.");
    }

    /**
     * Restore the selected archived routes.
     */
    public function restoreSelectedRoutes(): void
    {
        $routes = $this->routeListingQuery(withTrashed: true)
            ->onlyTrashed()
            ->whereKey($this->selectedRouteIdValues())
            ->get();

        if ($routes->isEmpty()) {
            Flux::toast(variant: 'warning', text: 'Selecione pelo menos uma rota arquivada.');
            $this->clearRouteSelection();

            return;
        }

        $routes->each(fn (SystemRoute $route) => $this->authorize('restore', $route));
        $routes->each->restore();

        $count = $routes->count();

        $this->clearRouteSelection();
        $this->resetPage();

        Flux::toast(variant: 'success', text: "{$count} rota(s) restaurada(s) com sucesso.");
    }

    /**
     * Export the currently filtered routes as JSON.
     */
    public function exportRoutesJson()
    {
        $this->authorize('viewAny', SystemRoute::class);

        $manifest = ($this->buildRoutesManifest)(
            $this->routeListingQuery(withTrashed: $this->scope === 'trashed')
                ->when($this->scope === 'trashed', fn (Builder $query) => $query->onlyTrashed())
                ->orderBy('name')
                ->get(['name', 'path']),
        );

        $fileName = sprintf('%s-routes.json', Str::slug($this->system->name));

        return response()->streamDownload(function () use ($manifest): void {
            echo json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }, $fileName, [
            'Content-Type' => 'application/json',
        ]);
    }

    /**
     * Re-render the page after catalog changes.
     */
    #[On('systems.saved.refresh')]
    #[On('system-routes.saved.refresh')]
    #[On('system-routes.deleted.refresh')]
    #[On('system-routes.restored.refresh')]
    #[On('system-routes.force-deleted.refresh')]
    #[On('entities.saved.refresh')]
    #[On('entities.deleted.refresh')]
    #[On('entities.restored.refresh')]
    #[On('entities.force-deleted.refresh')]
    #[On('monitors.saved.refresh')]
    #[On('monitors.deleted.refresh')]
    #[On('monitors.restored.refresh')]
    #[On('monitors.force-deleted.refresh')]
    public function refreshPage(): void
    {
        $this->normalizeTab();
        $this->clearRouteSelection();
    }

    /**
     * Get the available tabs for the current user.
     *
     * @return array<int, array{key: string, label: string}>
     */
    #[Computed]
    public function tabs(): array
    {
        return $this->availableTabs();
    }

    /**
     * Determine whether the current tab supports active/trash scoping.
     */
    #[Computed]
    public function supportsScopeToggle(): bool
    {
        return in_array($this->tab, ['routes', 'entities', 'monitors'], true);
    }

    /**
     * Build the summary cards shown in the system header.
     *
     * @return array<int, array{label: string, value: string, meta: string, color: string}>
     */
    #[Computed]
    public function summaryCards(): array
    {
        $cards = [];

        if ($this->currentUser()->can(PermissionName::SystemRoutesViewAny->value)) {
            $cards[] = [
                'label' => 'Rotas',
                'value' => (string) $this->routeQuery()->count(),
                'meta' => $this->routeQuery(withTrashed: true)->onlyTrashed()->count().' arquivada(s)',
                'color' => 'sky',
            ];
        }

        if ($this->currentUser()->can(PermissionName::EntitiesViewAny->value)) {
            $cards[] = [
                'label' => 'Entidades',
                'value' => (string) $this->entityQuery()->count(),
                'meta' => $this->entityQuery(withTrashed: true)->onlyTrashed()->count().' arquivada(s)',
                'color' => 'emerald',
            ];
        }

        if ($this->currentUser()->can(PermissionName::MonitorsViewAny->value)) {
            $cards[] = [
                'label' => 'Monitores',
                'value' => (string) $this->monitorQuery()->count(),
                'meta' => $this->monitorQuery()->where('is_active', true)->count().' ativo(s)',
                'color' => 'amber',
            ];
        }

        if ($this->currentUser()->can(PermissionName::MonitorRunsViewAny->value)) {
            $latestRun = $this->runQuery()->latest('started_at')->first();

            $cards[] = [
                'label' => 'Execuções',
                'value' => (string) $this->runQuery()->count(),
                'meta' => $latestRun
                    ? 'Última: '.$latestRun->status->label().' em '.$latestRun->started_at->format('d/m/Y H:i')
                    : 'Nenhuma execução ainda',
                'color' => 'violet',
            ];
        }

        if ($this->canViewAudits()) {
            $latestAudit = $this->systemAuditQuery()->latest('created_at')->first();

            $cards[] = [
                'label' => 'Auditoria',
                'value' => (string) $this->systemAuditQuery()->count(),
                'meta' => $latestAudit
                    ? 'Último evento em '.$latestAudit->created_at?->format('d/m/Y H:i')
                    : 'Nenhum evento auditado',
                'color' => 'zinc',
            ];
        }

        return $cards;
    }

    /**
     * Get the routes associated with the selected system.
     */
    #[Computed]
    public function routes(): LengthAwarePaginator
    {
        return $this->routeListingQuery(withTrashed: $this->scope === 'trashed')
            ->when($this->scope === 'trashed', fn (Builder $query) => $query->onlyTrashed())
            ->orderBy('name')
            ->paginate(10);
    }

    /**
     * Get the entities associated with the selected system.
     */
    #[Computed]
    public function entities(): Collection
    {
        return $this->entityQuery(withTrashed: $this->scope === 'trashed')
            ->when($this->scope === 'trashed', fn (Builder $query) => $query->onlyTrashed())
            ->withCount(['monitors as monitors_count' => fn (Builder $query) => $query->withTrashed()])
            ->orderBy('name')
            ->limit(12)
            ->get();
    }

    /**
     * Get the monitors associated with the selected system.
     */
    #[Computed]
    public function monitors(): Collection
    {
        return $this->monitorQuery(withTrashed: $this->scope === 'trashed')
            ->when($this->scope === 'trashed', fn (Builder $query) => $query->onlyTrashed())
            ->with([
                'entity:id,system_id,name,url',
                'entity.system:id,name',
                'latestRun',
            ])
            ->orderBy('name')
            ->limit(12)
            ->get();
    }

    /**
     * Get the recent runs associated with the selected system.
     */
    #[Computed]
    public function runs(): Collection
    {
        return $this->runQuery()
            ->with([
                'monitor:id,entity_id,name,deleted_at',
                'monitor.entity:id,system_id,name',
                'monitor.entity.system:id,name',
            ])
            ->latest('started_at')
            ->limit(12)
            ->get();
    }

    /**
     * Get the recent audit entries for the selected system context.
     */
    #[Computed]
    public function audits(): Collection
    {
        if (! $this->canViewAudits()) {
            return collect();
        }

        return $this->systemAuditQuery()
            ->with(['user:id,name', 'auditable'])
            ->latest('created_at')
            ->limit(12)
            ->get();
    }

    /**
     * Build the route URL for a system tab.
     */
    public function tabUrl(string $tab): string
    {
        $parameters = [
            'system' => $this->system,
            'tab' => $tab,
            'scope' => $this->scope,
        ];

        if ($tab === 'routes' && $this->routeSearch !== '') {
            $parameters['routes_q'] = $this->routeSearch;
        }

        return route('systems.show', $parameters);
    }

    /**
     * Build the route URL for a system scope toggle.
     */
    public function scopeUrl(string $scope): string
    {
        $parameters = [
            'system' => $this->system,
            'tab' => $this->tab,
            'scope' => $scope === 'trashed' ? 'trashed' : 'active',
        ];

        if ($this->tab === 'routes' && $this->routeSearch !== '') {
            $parameters['routes_q'] = $this->routeSearch;
        }

        return route('systems.show', $parameters);
    }

    /**
     * Resolve the event label for display.
     */
    public function eventLabel(string $event): string
    {
        return AuditPresenter::eventLabel($event);
    }

    /**
     * Resolve the event color for display.
     */
    public function eventColor(string $event): string
    {
        return AuditPresenter::eventColor($event);
    }

    /**
     * Resolve the auditable type label for display.
     */
    public function auditableTypeLabel(?string $type): string
    {
        return AuditPresenter::auditableTypeLabel($type);
    }

    /**
     * Resolve the auditable label for display.
     */
    public function auditableLabel(Audit $audit): string
    {
        return AuditPresenter::auditableLabel($audit);
    }

    /**
     * Summarize the modified values for display.
     *
     * @return array<int, array{attribute: string, old: string, new: string}>
     */
    public function changeSummaries(Audit $audit, int $limit = 4): array
    {
        return AuditPresenter::changeSummaries($audit, $limit);
    }

    /**
     * Resolve how many fields were modified.
     */
    public function modifiedCount(Audit $audit): int
    {
        return AuditPresenter::modifiedCount($audit);
    }

    /**
     * Normalize the selected tab against the user's available permissions.
     */
    protected function normalizeTab(): void
    {
        $availableTabs = collect($this->availableTabs())
            ->pluck('key')
            ->all();

        if ($availableTabs === []) {
            $this->tab = 'routes';

            return;
        }

        if (! in_array($this->tab, $availableTabs, true)) {
            $this->tab = $availableTabs[0];
        }
    }

    /**
     * Resolve the tabs available to the current user.
     *
     * @return array<int, array{key: string, label: string}>
     */
    protected function availableTabs(): array
    {
        $tabs = [];

        if ($this->currentUser()->can(PermissionName::SystemRoutesViewAny->value)) {
            $tabs[] = ['key' => 'routes', 'label' => 'Rotas'];
        }

        if ($this->currentUser()->can(PermissionName::EntitiesViewAny->value)) {
            $tabs[] = ['key' => 'entities', 'label' => 'Entidades'];
        }

        if ($this->currentUser()->can(PermissionName::MonitorsViewAny->value)) {
            $tabs[] = ['key' => 'monitors', 'label' => 'Monitores'];
        }

        if ($this->currentUser()->can(PermissionName::MonitorRunsViewAny->value)) {
            $tabs[] = ['key' => 'runs', 'label' => 'Execuções'];
        }

        if ($this->canViewAudits()) {
            $tabs[] = ['key' => 'audits', 'label' => 'Auditoria'];
        }

        return $tabs;
    }

    /**
     * Create the base query for the current system routes.
     */
    protected function routeQuery(bool $withTrashed = false): Builder
    {
        return SystemRoute::query()
            ->when($withTrashed, fn (Builder $query) => $query->withTrashed())
            ->whereBelongsTo($this->system);
    }

    /**
     * Create the filtered route listing query for the current system tab.
     */
    protected function routeListingQuery(bool $withTrashed = false): Builder
    {
        return $this->routeQuery(withTrashed: $withTrashed)
            ->when(
                $this->routeSearch !== '',
                function (Builder $query): void {
                    $term = '%'.trim($this->routeSearch).'%';

                    $query->where(function (Builder $nestedQuery) use ($term): void {
                        $nestedQuery
                            ->where('name', 'like', $term)
                            ->orWhere('path', 'like', $term);
                    });
                },
            );
    }

    /**
     * Create the base query for the current system entities.
     */
    protected function entityQuery(bool $withTrashed = false): Builder
    {
        return Entity::query()
            ->when($withTrashed, fn (Builder $query) => $query->withTrashed())
            ->accessibleBy($this->currentUser())
            ->whereBelongsTo($this->system);
    }

    /**
     * Create the base query for the current system monitors.
     */
    protected function monitorQuery(bool $withTrashed = false): Builder
    {
        return Monitor::query()
            ->when($withTrashed, fn (Builder $query) => $query->withTrashed())
            ->accessibleBy($this->currentUser())
            ->whereHas('entity', fn (Builder $query) => $query->where('system_id', $this->system->id));
    }

    /**
     * Create the base query for the current system runs.
     */
    protected function runQuery(): Builder
    {
        return MonitorRun::query()
            ->accessibleBy($this->currentUser())
            ->whereHas('monitor.entity', fn (Builder $query) => $query->where('system_id', $this->system->id));
    }

    /**
     * Create the base query for audit entries connected to this system.
     */
    protected function systemAuditQuery(): Builder
    {
        return Audit::query()->where(function (Builder $query): void {
            $query
                ->where(fn (Builder $systemQuery) => $systemQuery
                    ->where('auditable_type', System::class)
                    ->where('auditable_id', $this->system->id))
                ->orWhere(fn (Builder $routeQuery) => $routeQuery
                    ->where('auditable_type', SystemRoute::class)
                    ->whereIn('auditable_id', SystemRoute::withTrashed()
                        ->where('system_id', $this->system->id)
                        ->select('id')))
                ->orWhere(fn (Builder $entityQuery) => $entityQuery
                    ->where('auditable_type', Entity::class)
                    ->whereIn('auditable_id', Entity::withTrashed()
                        ->where('system_id', $this->system->id)
                        ->select('id')))
                ->orWhere(fn (Builder $monitorQuery) => $monitorQuery
                    ->where('auditable_type', Monitor::class)
                    ->whereIn('auditable_id', Monitor::withTrashed()
                        ->whereIn('entity_id', Entity::withTrashed()
                            ->where('system_id', $this->system->id)
                            ->select('id'))
                        ->select('id')));
        });
    }

    /**
     * Determine whether the current user can view audit context.
     */
    protected function canViewAudits(): bool
    {
        return $this->currentUser()->isGlobal()
            && $this->currentUser()->can(PermissionName::AuditsView->value);
    }

    /**
     * Resolve the selected routes as integer IDs.
     *
     * @return array<int, int>
     */
    protected function selectedRouteIdValues(): array
    {
        return collect($this->selectedRouteIds)
            ->map(fn (string|int $id): int => (int) $id)
            ->filter()
            ->values()
            ->all();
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
        return view('livewire.systems.show');
    }
}
