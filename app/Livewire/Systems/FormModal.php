<?php

namespace App\Livewire\Systems;

use App\Livewire\Support\BaseFormModal;
use App\Models\System;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;

class FormModal extends BaseFormModal
{
    public string $name = '';

    /**
     * Open the modal for creating or editing a system.
     */
    #[On('systems.form-modal.open')]
    public function open(?int $systemId = null): void
    {
        if ($systemId) {
            $this->authorize('update', System::query()->findOrFail($systemId));
        } else {
            $this->authorize('create', System::class);
        }

        $this->openFormModal($systemId);
    }

    /**
     * Persist the current system data.
     */
    public function save(): void
    {
        $this->name = trim($this->name);

        $validated = $this->validate();

        if ($this->editingRecordId) {
            $system = System::query()->findOrFail($this->editingRecordId);

            $this->authorize('update', $system);

            $system->update($validated);

            $this->dispatchSuccess('systems.saved', Index::class, 'Sistema atualizado com sucesso.');

            return;
        }

        $this->authorize('create', System::class);

        System::query()->create($validated);

        $this->dispatchSuccess('systems.saved', Index::class, 'Sistema cadastrado com sucesso.');
    }

    /**
     * Get the modal heading.
     */
    #[Computed]
    public function modalHeading(): string
    {
        return $this->editingRecordId
            ? 'Editar sistema'
            : 'Novo sistema';
    }

    /**
     * Get the modal description.
     */
    #[Computed]
    public function modalSubheading(): string
    {
        return $this->editingRecordId
            ? 'Atualize o nome do sistema para manter o catálogo organizado.'
            : 'Cadastre um novo portal para agrupar rotas e entidades.';
    }

    /**
     * Get the submit button label.
     */
    #[Computed]
    public function submitLabel(): string
    {
        return $this->editingRecordId
            ? 'Salvar alterações'
            : 'Cadastrar sistema';
    }

    /**
     * The validation rules for the modal.
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(System::class, 'name')->ignore($this->editingRecordId),
            ],
        ];
    }

    /**
     * Resolve the system being edited.
     */
    protected function resolveRecord(int $recordId): Model
    {
        return System::query()->findOrFail($recordId);
    }

    /**
     * Fill the form from the given system.
     */
    protected function fillForm(Model $record): void
    {
        /** @var System $record */
        $this->name = $record->name;
    }

    /**
     * Reset the form fields.
     */
    protected function resetFormFields(): void
    {
        $this->name = '';
    }

    public function render(): View
    {
        return view('livewire.systems.form-modal');
    }
}
