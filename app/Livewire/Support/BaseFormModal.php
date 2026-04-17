<?php

namespace App\Livewire\Support;

use Illuminate\Database\Eloquent\Model;

abstract class BaseFormModal extends BaseModal
{
    public ?int $editingRecordId = null;

    /**
     * Bootstrap the modal state.
     */
    public function mount(): void
    {
        $this->resetModalState();
    }

    /**
     * Open the modal for creating or editing a record.
     */
    protected function openFormModal(?int $recordId = null): void
    {
        $this->resetValidation();
        $this->editingRecordId = $recordId;

        if ($recordId) {
            $this->fillForm($this->resolveRecord($recordId));
        } else {
            $this->resetFormFields();
        }

        $this->show = true;
    }

    /**
     * Reset the form state for the next interaction.
     */
    protected function resetModalState(): void
    {
        $this->editingRecordId = null;
        $this->resetFormFields();
    }

    /**
     * Resolve the record being edited.
     */
    abstract protected function resolveRecord(int $recordId): Model;

    /**
     * Fill the form from the given record.
     */
    abstract protected function fillForm(Model $record): void;

    /**
     * Reset the form fields to their defaults.
     */
    abstract protected function resetFormFields(): void;
}
