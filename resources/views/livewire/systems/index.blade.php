<section class="w-full space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div class="space-y-1">
            <flux:heading size="xl">Sistemas</flux:heading>
            <flux:subheading>Cadastre os portais que agrupam rotas e entidades.</flux:subheading>
        </div>

        @can('create', \App\Models\System::class)
            <flux:button variant="primary" type="button" wire:click="openCreateModal">
                Novo sistema
            </flux:button>
        @endcan
    </div>

    <div class="flex flex-wrap gap-2">
        <flux:button
            :variant="$scope === 'active' ? 'primary' : 'filled'"
            type="button"
            wire:click="setScope('active')"
        >
            Ativos
        </flux:button>

        <flux:button
            :variant="$scope === 'trashed' ? 'primary' : 'filled'"
            type="button"
            wire:click="setScope('trashed')"
        >
            Lixeira
        </flux:button>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="mb-6 grid gap-4 xl:grid-cols-[minmax(0,1fr)_auto]">
            <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_auto]">
                <flux:input
                    wire:model.live.debounce.350ms="search"
                    label="Buscar sistema"
                    placeholder="Ex.: Portal Executivo"
                />

                <div class="flex items-end">
                    <flux:button variant="filled" type="button" wire:click="clearFilters" :disabled="! $this->hasActiveFilters">
                        Limpar filtros
                    </flux:button>
                </div>
            </div>

            <div class="flex flex-wrap items-end justify-start gap-2 xl:justify-end">
                @if ($this->systems->count() > 0)
                    <flux:button variant="filled" type="button" wire:click="selectVisibleSystems">
                        Selecionar página
                    </flux:button>
                @endif

                @if (count($selectedIds) > 0)
                    <flux:badge color="zinc">{{ count($selectedIds) }} selecionado(s)</flux:badge>

                    @if ($scope === 'trashed')
                        <flux:button variant="primary" type="button" wire:click="restoreSelected">
                            Restaurar selecionados
                        </flux:button>
                    @else
                        <flux:button variant="danger" type="button" wire:click="archiveSelected">
                            Arquivar selecionados
                        </flux:button>
                    @endif

                    <flux:button variant="filled" type="button" wire:click="clearSelection">
                        Limpar seleção
                    </flux:button>
                @endif
            </div>
        </div>

        <div class="mb-6 space-y-1">
            <flux:heading>{{ $scope === 'trashed' ? 'Sistemas arquivados' : 'Sistemas cadastrados' }}</flux:heading>
            <flux:subheading>
                {{ $scope === 'trashed'
                    ? 'Restaure um sistema para retomar o catálogo ou exclua-o permanentemente.'
                    : 'Ao arquivar um sistema, suas rotas e entidades vinculadas também irão para a lixeira.' }}
            </flux:subheading>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column></flux:table.column>
                <flux:table.column>Sistema</flux:table.column>
                <flux:table.column>Rotas</flux:table.column>
                <flux:table.column>Entidades</flux:table.column>
                <flux:table.column align="end">Ações</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->systems as $system)
                    <flux:table.row :key="$system->id">
                        <flux:table.cell>
                            <label class="sr-only" for="system-select-{{ $system->id }}">Selecionar sistema</label>
                            <input
                                id="system-select-{{ $system->id }}"
                                type="checkbox"
                                wire:model.live="selectedIds"
                                value="{{ $system->id }}"
                                class="h-4 w-4 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-500 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white"
                            >
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="space-y-1">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $system->name }}</div>

                                @if ($scope === 'trashed' && $system->deleted_at)
                                    <flux:text>Arquivado em {{ $system->deleted_at->format('d/m/Y H:i:s') }}</flux:text>
                                @endif
                            </div>
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge color="sky">{{ $system->routes_count }} rota(s)</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge color="emerald">{{ $system->entities_count }} entidade(s)</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-2">
                                @if ($scope === 'trashed')
                                    @can('restore', $system)
                                        <flux:button variant="primary" type="button" wire:click="openRestoreModal({{ $system->id }})">
                                            Restaurar
                                        </flux:button>
                                    @endcan

                                    @can('forceDelete', $system)
                                        <flux:button variant="danger" type="button" wire:click="openForceDeleteModal({{ $system->id }})">
                                            Excluir permanente
                                        </flux:button>
                                    @endcan
                                @else
                                    @can('view', $system)
                                        <flux:button variant="primary" :href="route('systems.show', $system)" wire:navigate>
                                            Abrir sistema
                                        </flux:button>
                                    @endcan

                                    @can('update', $system)
                                        <flux:button variant="filled" type="button" wire:click="openEditModal({{ $system->id }})">
                                            Editar
                                        </flux:button>
                                    @endcan

                                    @can('delete', $system)
                                        <flux:button variant="danger" type="button" wire:click="openDeleteModal({{ $system->id }})">
                                            Arquivar
                                        </flux:button>
                                    @endcan
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5">
                            {{ $scope === 'trashed' ? 'Nenhum sistema arquivado.' : 'Nenhum sistema cadastrado ainda.' }}
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>

        @if ($this->systems->hasPages())
            <div class="mt-6">
                <flux:pagination :paginator="$this->systems" />
            </div>
        @endif
    </div>

    <livewire:systems.form-modal wire:key="systems-form-modal" />
    <livewire:systems.delete-modal wire:key="systems-delete-modal" />
</section>
