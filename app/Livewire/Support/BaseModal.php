<?php

namespace App\Livewire\Support;

use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

abstract class BaseModal extends Component
{
    use AuthorizesRequests;

    public bool $show = false;

    /**
     * Cancel the modal interaction.
     */
    public function cancel(): void
    {
        $this->close();
    }

    /**
     * Close the modal and reset its internal state.
     */
    public function close(): void
    {
        $this->show = false;

        $this->resetModal();
    }

    /**
     * Keep modal state clean when it is closed externally.
     */
    public function updatedShow(bool $value): void
    {
        if (! $value) {
            $this->resetModal();
        }
    }

    /**
     * Dispatch a success event after a persisted action.
     */
    protected function dispatchSuccess(string $event, string $target, string $message): void
    {
        $this->close();

        Flux::toast(variant: 'success', text: $message);

        $this->dispatch($event.'.refresh');
        $this->dispatch($event)->to($target);
    }

    /**
     * Reset the current modal state.
     */
    protected function resetModal(): void
    {
        $this->resetValidation();
        $this->resetModalState();
    }

    /**
     * Reset resource-specific modal state.
     */
    abstract protected function resetModalState(): void;
}
