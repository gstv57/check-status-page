<div>
    <x-crud.modal
        wire:model="show"
        class="max-w-2xl"
        :heading="$this->modalHeading"
        :subheading="$this->modalSubheading"
    >
        @if ($this->systems->isEmpty())
            <div class="space-y-6">
                <flux:callout
                    variant="warning"
                    icon="exclamation-circle"
                    heading="Nenhum sistema disponível"
                    text="Cadastre um sistema antes de criar uma entidade."
                />

                <div class="flex justify-end">
                    <flux:button variant="filled" type="button" wire:click="cancel">
                        Fechar
                    </flux:button>
                </div>
            </div>
        @else
            <div class="space-y-6">
                <form wire:submit="save" class="space-y-6">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="space-y-2">
                            <flux:select wire:model="systemId" label="Sistema" :disabled="$this->hasLockedSystem" required>
                                @foreach ($this->systems as $system)
                                    <option value="{{ $system->id }}" wire:key="entity-modal-option-{{ $system->id }}">
                                        {{ $system->name }}
                                    </option>
                                @endforeach
                            </flux:select>

                            @if ($this->hasLockedSystem)
                                <flux:text>Esta ação está vinculada ao sistema {{ $this->currentSystemName }}.</flux:text>
                            @endif
                        </div>

                        <flux:input
                            wire:model="name"
                            label="Nome"
                            placeholder="Ex.: Prefeitura de Sorocaba"
                            required
                        />

                        <div class="md:col-span-2">
                            <flux:input
                                wire:model="url"
                                label="URL base"
                                placeholder="Ex.: https://www.sorocaba.sp.gov.br"
                                required
                            />
                        </div>
                    </div>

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
                        :auditable-type="\App\Models\Entity::class"
                        :auditable-id="$editingRecordId"
                        :wire:key="'entity-audits-'.$editingRecordId"
                    />
                @endif
            </div>
        @endif
    </x-crud.modal>
</div>
