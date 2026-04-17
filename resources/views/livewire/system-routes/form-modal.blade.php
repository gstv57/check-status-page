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
                    text="Cadastre um sistema antes de criar uma rota."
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
                        @if ($this->hasLockedSystem)
                            <div class="md:col-span-2">
                                <flux:field>
                                    <flux:label>Sistema</flux:label>
                                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 text-sm text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                                        {{ $this->currentSystemName }}
                                    </div>
                                </flux:field>
                            </div>
                        @else
                            <flux:select wire:model="systemId" label="Sistema" required>
                                @foreach ($this->systems as $system)
                                    <option value="{{ $system->id }}" wire:key="system-route-modal-option-{{ $system->id }}">
                                        {{ $system->name }}
                                    </option>
                                @endforeach
                            </flux:select>
                        @endif

                        <flux:input
                            wire:model="name"
                            label="Nome"
                            placeholder="Ex.: home.index"
                            required
                        />

                        <div class="md:col-span-2">
                            <flux:input
                                wire:model="path"
                                label="Path"
                                placeholder="Ex.: /transparencia"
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
                        :auditable-type="\App\Models\SystemRoute::class"
                        :auditable-id="$editingRecordId"
                        :wire:key="'system-route-audits-'.$editingRecordId"
                    />
                @endif
            </div>
        @endif
    </x-crud.modal>
</div>
