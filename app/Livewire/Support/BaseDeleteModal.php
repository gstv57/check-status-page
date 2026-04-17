<?php

namespace App\Livewire\Support;

abstract class BaseDeleteModal extends BaseModal
{
    public ?int $deletingRecordId = null;

    public string $operation = 'archive';

    public string $recordLabel = '';

    /**
     * Bootstrap the modal state.
     */
    public function mount(): void
    {
        $this->resetModalState();
    }

    /**
     * Open the deletion modal for a specific record.
     */
    protected function openDeleteModal(int $recordId, string $recordLabel, string $operation = 'archive'): void
    {
        $this->resetValidation();
        $this->deletingRecordId = $recordId;
        $this->operation = $operation;
        $this->recordLabel = $recordLabel;
        $this->show = true;
    }

    /**
     * Reset the modal state for the next interaction.
     */
    protected function resetModalState(): void
    {
        $this->deletingRecordId = null;
        $this->operation = 'archive';
        $this->recordLabel = '';
        $this->resetDeletionDetails();
    }

    /**
     * Reset resource-specific deletion details.
     */
    protected function resetDeletionDetails(): void
    {
        //
    }
}
