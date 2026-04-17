<?php

namespace App\Livewire\SystemRoutes;

use App\Livewire\Support\BaseFormModal;
use App\Models\System;
use App\Models\SystemRoute;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;

class FormModal extends BaseFormModal
{
    public string $contextSystemId = '';

    public string $name = '';

    public string $path = '';

    public string $systemId = '';

    /**
     * Open the modal for creating or editing a route.
     */
    #[On('system-routes.form-modal.open')]
    public function open(?int $routeId = null, ?int $systemId = null): void
    {
        $this->contextSystemId = $systemId ? (string) $systemId : '';

        if ($routeId) {
            $this->authorize('update', $this->resolveRouteQuery()->findOrFail($routeId));
        } else {
            $this->authorize('create', SystemRoute::class);
        }

        $this->openFormModal($routeId);
    }

    /**
     * Persist the current route data.
     */
    public function save(): void
    {
        $this->name = trim($this->name);
        $this->path = $this->normalizePath($this->path);

        $validated = $this->validate();
        $systemId = $this->activeSystemId();

        $payload = [
            'system_id' => $systemId,
            'name' => $validated['name'],
            'path' => $validated['path'],
        ];

        if ($this->editingRecordId) {
            $route = $this->resolveRouteQuery()->findOrFail($this->editingRecordId);

            $this->authorize('update', $route);

            $route->update($payload);

            $this->dispatchSuccess('system-routes.saved', Index::class, 'Rota atualizada com sucesso.');

            return;
        }

        $this->authorize('create', SystemRoute::class);

        SystemRoute::query()->create($payload);

        $this->dispatchSuccess('system-routes.saved', Index::class, 'Rota cadastrada com sucesso.');
    }

    /**
     * Get the modal heading.
     */
    #[Computed]
    public function modalHeading(): string
    {
        return $this->editingRecordId
            ? 'Editar rota'
            : 'Nova rota';
    }

    /**
     * Get the modal description.
     */
    #[Computed]
    public function modalSubheading(): string
    {
        return $this->hasLockedSystem()
            ? 'Cadastre os paths monitoráveis vinculados a este sistema.'
            : 'As rotas pertencem a um sistema e representam os paths que serão verificados no futuro.';
    }

    /**
     * Get the submit button label.
     */
    #[Computed]
    public function submitLabel(): string
    {
        return $this->editingRecordId
            ? 'Salvar alterações'
            : 'Cadastrar rota';
    }

    /**
     * Determine whether the system is locked by the current page context.
     */
    #[Computed]
    public function hasLockedSystem(): bool
    {
        return $this->contextSystemId !== '';
    }

    /**
     * Get the current system name.
     */
    #[Computed]
    public function currentSystemName(): string
    {
        $systemId = (int) ($this->systemId !== '' ? $this->systemId : $this->contextSystemId);

        if ($systemId === 0) {
            return '';
        }

        return (string) ($this->systems->firstWhere('id', $systemId)?->name ?? '');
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
     * The validation rules for the modal.
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'systemId' => [
                'required',
                'integer',
                Rule::exists((new System())->getTable(), 'id')
                    ->where(fn ($query) => $query->whereNull('deleted_at')),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(SystemRoute::class, 'name')
                    ->where(fn ($query) => $query->where('system_id', $this->activeSystemId()))
                    ->ignore($this->editingRecordId),
            ],
            'path' => ['required', 'string', 'max:2048', 'starts_with:/'],
        ];
    }

    /**
     * Resolve the route being edited.
     */
    protected function resolveRecord(int $recordId): Model
    {
        return $this->resolveRouteQuery()
            ->findOrFail($recordId);
    }

    /**
     * Fill the form from the given route.
     */
    protected function fillForm(Model $record): void
    {
        /** @var SystemRoute $record */
        $this->systemId = (string) $record->system_id;
        $this->name = $record->name;
        $this->path = $record->path;
    }

    /**
     * Reset the form fields.
     */
    protected function resetFormFields(): void
    {
        $this->systemId = $this->defaultSystemId();
        $this->name = '';
        $this->path = '';
    }

    /**
     * Get the default system selection.
     */
    protected function defaultSystemId(): string
    {
        if ($this->contextSystemId !== '') {
            return $this->contextSystemId;
        }

        $system = System::query()->orderBy('name')->first();

        return $system ? (string) $system->id : '';
    }

    /**
     * Resolve the effective system for the current interaction.
     */
    protected function activeSystemId(): int
    {
        return (int) ($this->hasLockedSystem() ? $this->contextSystemId : $this->systemId);
    }

    /**
     * Create the base query for route resolution in this modal.
     */
    protected function resolveRouteQuery(): Builder
    {
        return SystemRoute::query()->when(
            $this->contextSystemId !== '',
            fn ($query) => $query->where('system_id', (int) $this->contextSystemId),
        );
    }

    /**
     * Reset the form modal state.
     */
    protected function resetModalState(): void
    {
        $this->contextSystemId = '';

        parent::resetModalState();
    }

    /**
     * Normalize the path before persisting it.
     */
    protected function normalizePath(string $path): string
    {
        $path = trim($path);

        if ($path === '') {
            return '';
        }

        if ($path === '/') {
            return '/';
        }

        return '/'.ltrim($path, '/');
    }

    public function render(): View
    {
        return view('livewire.system-routes.form-modal');
    }
}
