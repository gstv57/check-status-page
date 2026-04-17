<div>
    @php
        $isRestore = $operation === 'restore';
        $isForceDelete = $operation === 'force-delete';
    @endphp

    <x-crud.modal
        wire:model="show"
        :heading="$isRestore ? 'Restaurar rota' : ($isForceDelete ? 'Excluir rota permanentemente' : 'Arquivar rota')"
        :subheading="$isRestore
            ? 'Confirme a restauração desta rota no sistema selecionado.'
            : ($isForceDelete
                ? 'Confirme a exclusão definitiva desta rota do sistema selecionado.'
                : 'Confirme o arquivamento desta rota do sistema selecionado.')"
    >
        <div class="space-y-6">
            <flux:callout
                :variant="$isRestore ? 'warning' : 'danger'"
                icon="exclamation-triangle"
                :heading="$isRestore ? 'Ação com impacto operacional' : ($isForceDelete ? 'Ação permanente' : 'Item irá para a lixeira')"
                :text="$isRestore
                    ? 'A rota voltará a aparecer nas listagens e poderá ser usada novamente.'
                    : ($isForceDelete
                        ? 'A rota será removida do catálogo e não poderá ser recuperada automaticamente.'
                        : 'A rota sairá das listagens principais, mas poderá ser restaurada depois.')"
            />

            @if (! $isRestore && ! $isForceDelete && $monitorsCount > 0)
                <flux:callout
                    variant="warning"
                    icon="shield-exclamation"
                    heading="Rota em uso por monitoramentos"
                    text="{{ $monitorsCount }} monitoramento(s) selecionam esta rota. Ajuste esses monitores antes de arquivá-la."
                />
            @endif

            <div class="space-y-2">
                <flux:text>
                    Sistema: <span class="font-semibold text-zinc-900 dark:text-white">{{ $systemName }}</span>
                </flux:text>

                <flux:text>
                    Rota: <span class="font-semibold text-zinc-900 dark:text-white">{{ $recordLabel }}</span>
                </flux:text>

                <flux:text>
                    Path: <code>{{ $path }}</code>
                </flux:text>
            </div>

            <div class="flex justify-end gap-2">
                <flux:button variant="filled" type="button" wire:click="cancel">
                    Cancelar
                </flux:button>

                @if ($isRestore)
                    <flux:button variant="primary" type="button" wire:click="restore">
                        Restaurar rota
                    </flux:button>
                @elseif ($isForceDelete)
                    <flux:button variant="danger" type="button" wire:click="forceDelete">
                        Excluir permanentemente
                    </flux:button>
                @else
                    <flux:button variant="danger" type="button" wire:click="delete" :disabled="$monitorsCount > 0">
                        Arquivar rota
                    </flux:button>
                @endif
            </div>
        </div>
    </x-crud.modal>
</div>
