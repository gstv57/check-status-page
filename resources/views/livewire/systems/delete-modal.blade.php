<div>
    @php
        $isRestore = $operation === 'restore';
        $isForceDelete = $operation === 'force-delete';
    @endphp

    <x-crud.modal
        wire:model="show"
        :heading="$isRestore ? 'Restaurar sistema' : ($isForceDelete ? 'Excluir sistema permanentemente' : 'Arquivar sistema')"
        :subheading="$isRestore
            ? 'Confirme a restauração deste sistema e de todos os registros vinculados a ele.'
            : ($isForceDelete
                ? 'Confirme a exclusão definitiva deste sistema e de todos os registros vinculados a ele.'
                : 'Confirme o arquivamento deste sistema e de todos os registros vinculados a ele.')"
    >
        <div class="space-y-6">
            <flux:callout
                :variant="$isRestore ? 'warning' : 'danger'"
                icon="exclamation-triangle"
                :heading="$isRestore ? 'Ação com impacto no catálogo' : ($isForceDelete ? 'Ação permanente' : 'Itens irão para a lixeira')"
                :text="$isRestore
                    ? 'O sistema e seus vínculos voltarão a aparecer nas listagens principais.'
                    : ($isForceDelete
                        ? 'Essa exclusão não poderá ser desfeita.'
                        : 'Você poderá restaurar o sistema posteriormente pela lixeira.')"
            />

            <div class="space-y-2">
                <flux:text>
                    Você está prestes a {{ $isRestore ? 'restaurar' : ($isForceDelete ? 'excluir permanentemente' : 'arquivar') }} o sistema
                    <span class="font-semibold text-zinc-900 dark:text-white">{{ $recordLabel }}</span>.
                </flux:text>

                <flux:text>
                    Isso também {{ $isRestore ? 'restaurará' : ($isForceDelete ? 'removerá permanentemente' : 'arquivará') }}
                    {{ $routesCount }} rota(s) e {{ $entitiesCount }} entidade(s) vinculadas.
                </flux:text>
            </div>

            <div class="flex justify-end gap-2">
                <flux:button variant="filled" type="button" wire:click="cancel">
                    Cancelar
                </flux:button>

                @if ($isRestore)
                    <flux:button variant="primary" type="button" wire:click="restore">
                        Restaurar sistema
                    </flux:button>
                @elseif ($isForceDelete)
                    <flux:button variant="danger" type="button" wire:click="forceDelete">
                        Excluir permanentemente
                    </flux:button>
                @else
                    <flux:button variant="danger" type="button" wire:click="delete">
                        Arquivar sistema
                    </flux:button>
                @endif
            </div>
        </div>
    </x-crud.modal>
</div>
