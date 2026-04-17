<div>
    <x-crud.modal
        wire:model="show"
        :heading="$this->modalHeading"
        :subheading="$this->modalSubheading"
    >
        <div class="space-y-6">
            <form wire:submit="save" class="space-y-6">
                <flux:input
                    wire:model="name"
                    label="Nome"
                    placeholder="Ex.: Portal Executivo"
                    required
                    autofocus
                />

                <div class="flex justify-end gap-2">
                    <flux:button variant="filled" type="button" wire:click="cancel">
                        Cancelar
                    </flux:button>

                    <flux:button variant="primary" type="submit">
                        {{ $this->submitLabel }}
                    </flux:button>
                </div>
            </form>

            @if ($editingRecordId && auth()->user()->can(\App\Enums\PermissionName::AuditsView->value))
                <livewire:audits.recent-entries
                    :auditable-type="\App\Models\System::class"
                    :auditable-id="$editingRecordId"
                    :wire:key="'system-audits-'.$editingRecordId"
                />
            @endif
        </div>
    </x-crud.modal>
</div>
