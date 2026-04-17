<div>
    @php
        $isRestore = $operation === 'restore';
        $isForceDelete = $operation === 'force-delete';
    @endphp

    <x-crud.modal
        wire:model="show"
        :heading="$isRestore ? 'Restaurar entidade' : ($isForceDelete ? 'Excluir entidade permanentemente' : 'Arquivar entidade')"
        :subheading="$isRestore
            ? 'Confirme a restauração desta entidade no sistema selecionado.'
            : ($isForceDelete
                ? 'Confirme a exclusão definitiva desta entidade do sistema selecionado.'
                : 'Confirme o arquivamento desta entidade do sistema selecionado.')"
    >
        <div class="space-y-6">
            <flux:callout
                :variant="$isRestore ? 'warning' : 'danger'"
                icon="exclamation-triangle"
                :heading="$isRestore ? 'Ação com impacto operacional' : ($isForceDelete ? 'Ação permanente' : 'Item irá para a lixeira')"
                :text="$isRestore
                    ? 'A entidade e seus monitores voltarão a aparecer nas listagens principais.'
                    : ($isForceDelete
                        ? 'A entidade será removida do catálogo e não poderá ser recuperada automaticamente.'
                        : 'A entidade e seus monitores irão para a lixeira e poderão ser restaurados depois.')"
            />

            <div class="space-y-2">
                <flux:text>
                    Sistema: <span class="font-semibold text-zinc-900 dark:text-white">{{ $systemName }}</span>
                </flux:text>

                <flux:text>
                    Entidade: <span class="font-semibold text-zinc-900 dark:text-white">{{ $recordLabel }}</span>
                </flux:text>

                <flux:text>
                    URL base: <span class="font-semibold text-zinc-900 dark:text-white">{{ $url }}</span>
                </flux:text>

                <flux:text>
                    Monitoramentos afetados: <span class="font-semibold text-zinc-900 dark:text-white">{{ $monitorsCount }}</span>
                </flux:text>
            </div>

            <div class="flex justify-end gap-2">
                <flux:button variant="filled" type="button" wire:click="cancel">
                    Cancelar
                </flux:button>

                @if ($isRestore)
                    <flux:button variant="primary" type="button" wire:click="restore">
                        Restaurar entidade
                    </flux:button>
                @elseif ($isForceDelete)
                    <flux:button variant="danger" type="button" wire:click="forceDelete">
                        Excluir permanentemente
                    </flux:button>
                @else
                    <flux:button variant="danger" type="button" wire:click="delete">
                        Arquivar entidade
                    </flux:button>
                @endif
            </div>
        </div>
    </x-crud.modal>
</div>
