<div>
    @php
        $isRestore = $operation === 'restore';
        $isForceDelete = $operation === 'force-delete';
    @endphp

    <x-crud.modal
        wire:model="show"
        class="max-w-lg"
        :heading="$isRestore ? 'Restaurar monitor' : ($isForceDelete ? 'Excluir monitor permanentemente' : 'Arquivar monitor')"
        :subheading="$isRestore
            ? 'Confirme a restauração deste monitor.'
            : ($isForceDelete
                ? 'Essa ação também removerá o histórico de execuções deste monitor.'
                : 'O monitor sairá da operação principal, mas manterá o histórico até uma exclusão permanente.')"
    >
        <div class="space-y-6">
            <flux:callout
                :variant="$isRestore ? 'warning' : 'danger'"
                icon="x-circle"
                :heading="$isRestore ? 'Confirme a restauração' : ($isForceDelete ? 'Confirme a exclusão permanente' : 'Confirme o arquivamento')"
                :text="sprintf(
                    $isRestore
                        ? 'Você está prestes a restaurar o monitor \"%s\".'
                        : ($isForceDelete
                            ? 'Você está prestes a excluir permanentemente o monitor \"%s\".'
                            : 'Você está prestes a arquivar o monitor \"%s\".'),
                    $recordLabel,
                )"
            />

            <flux:text>
                Execuções registradas: <span class="font-semibold text-zinc-900 dark:text-white">{{ $runsCount }}</span>
            </flux:text>

            <div class="flex justify-end gap-2">
                <flux:button variant="filled" type="button" wire:click="cancel">
                    Cancelar
                </flux:button>

                @if ($isRestore)
                    <flux:button variant="primary" type="button" wire:click="restore">
                        Restaurar monitor
                    </flux:button>
                @elseif ($isForceDelete)
                    <flux:button variant="danger" type="button" wire:click="forceDelete">
                        Excluir permanentemente
                    </flux:button>
                @else
                    <flux:button variant="danger" type="button" wire:click="delete">
                        Arquivar monitor
                    </flux:button>
                @endif
            </div>
        </div>
    </x-crud.modal>
</div>
