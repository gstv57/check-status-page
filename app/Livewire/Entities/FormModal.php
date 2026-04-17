<?php

namespace App\Livewire\Entities;

use App\Livewire\Support\BaseFormModal;
use App\Models\Entity;
use App\Models\System;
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

    public string $systemId = '';

    public string $url = '';

    /**
     * Open the modal for creating or editing an entity.
     */
    #[On('entities.form-modal.open')]
    public function open(?int $entityId = null, ?int $systemId = null): void
    {
        $this->contextSystemId = $systemId ? (string) $systemId : '';

        if ($entityId) {
            $this->authorize('update', $this->resolveEntityQuery()->findOrFail($entityId));
        } else {
            $this->authorize('create', Entity::class);
        }

        $this->openFormModal($entityId);
    }

    /**
     * Persist the current entity data.
     */
    public function save(): void
    {
        $this->name = trim($this->name);
        $this->url = $this->normalizeUrl($this->url);

        $validated = $this->validate();

        $payload = [
            'system_id' => $this->activeSystemId(),
            'name' => $validated['name'],
            'url' => $validated['url'],
        ];

        if ($this->editingRecordId) {
            $entity = $this->resolveEntityQuery()->findOrFail($this->editingRecordId);

            $this->authorize('update', $entity);

            $entity->update($payload);

            $this->dispatchSuccess('entities.saved', Index::class, 'Entidade atualizada com sucesso.');

            return;
        }

        $this->authorize('create', Entity::class);

        Entity::query()->create($payload);

        $this->dispatchSuccess('entities.saved', Index::class, 'Entidade cadastrada com sucesso.');
    }

    /**
     * Get the modal heading.
     */
    #[Computed]
    public function modalHeading(): string
    {
        return $this->editingRecordId
            ? 'Editar entidade'
            : 'Nova entidade';
    }

    /**
     * Get the modal description.
     */
    #[Computed]
    public function modalSubheading(): string
    {
        return $this->hasLockedSystem()
            ? 'Cadastre entidades vinculadas a este sistema sem perder o contexto do catálogo.'
            : 'Cada entidade pertence a um sistema e possui uma URL base própria.';
    }

    /**
     * Get the submit button label.
     */
    #[Computed]
    public function submitLabel(): string
    {
        return $this->editingRecordId
            ? 'Salvar alterações'
            : 'Cadastrar entidade';
    }

    /**
     * Get the available systems.
     */
    #[Computed]
    public function systems(): Collection
    {
        return System::query()
            ->when(
                $this->contextSystemId !== '',
                fn ($query) => $query->whereKey((int) $this->contextSystemId),
            )
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Determine whether the current interaction is locked to a system.
     */
    #[Computed]
    public function hasLockedSystem(): bool
    {
        return $this->contextSystemId !== '';
    }

    /**
     * Get the current system name for contextual copy.
     */
    #[Computed]
    public function currentSystemName(): string
    {
        $systemId = $this->activeSystemId();

        if ($systemId === 0) {
            return '';
        }

        return (string) ($this->systems->firstWhere('id', $systemId)?->name ?? '');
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
                Rule::unique(Entity::class, 'name')
                    ->where(fn ($query) => $query->where('system_id', $this->activeSystemId()))
                    ->ignore($this->editingRecordId),
            ],
            'url' => [
                'required',
                'string',
                'max:2048',
                'url',
                Rule::unique(Entity::class, 'url')
                    ->where(fn ($query) => $query->where('system_id', $this->activeSystemId()))
                    ->ignore($this->editingRecordId),
            ],
        ];
    }

    /**
     * Resolve the entity being edited.
     */
    protected function resolveRecord(int $recordId): Model
    {
        return $this->resolveEntityQuery()->findOrFail($recordId);
    }

    /**
     * Fill the form from the given entity.
     */
    protected function fillForm(Model $record): void
    {
        /** @var Entity $record */
        $this->systemId = (string) $record->system_id;
        $this->name = $record->name;
        $this->url = $record->url;
    }

    /**
     * Reset the form fields.
     */
    protected function resetFormFields(): void
    {
        $this->systemId = $this->defaultSystemId();
        $this->name = '';
        $this->url = '';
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
     * Create the base query for entity resolution in this modal.
     */
    protected function resolveEntityQuery(): Builder
    {
        return Entity::query()->when(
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
     * Normalize the URL before persisting it.
     */
    protected function normalizeUrl(string $url): string
    {
        $url = trim($url);

        if ($url === '') {
            return '';
        }

        return rtrim($url, '/');
    }

    public function render(): View
    {
        return view('livewire.entities.form-modal');
    }
}
