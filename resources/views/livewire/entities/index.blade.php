<section class="w-full space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div class="space-y-1">
            <flux:heading size="xl">Entidades</flux:heading>
            <flux:subheading>Cadastre as entidades que utilizam um sistema e possuem uma URL base.</flux:subheading>
        </div>

        @can('create', \App\Models\Entity::class)
            <flux:button
                variant="primary"
                type="button"
                wire:click="openCreateModal"
                :disabled="$this->systems->isEmpty()"
            >
                Nova entidade
            </flux:button>
        @endcan
    </div>

    @if ($this->systems->isEmpty())
        <flux:callout
            variant="warning"
            icon="exclamation-circle"
            heading="Cadastre um sistema primeiro"
            text="As entidades dependem de um sistema para existir."
        />
    @endif

    <div class="flex flex-wrap gap-2">
        <flux:button
            :variant="$scope === 'active' ? 'primary' : 'filled'"
            type="button"
            wire:click="setScope('active')"
        >
            Ativas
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
            <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_220px_auto]">
                <flux:input
                    wire:model.live.debounce.350ms="search"
                    label="Buscar entidade"
                    placeholder="Nome, URL ou sistema"
                />

                <flux:select wire:model.live="systemId" label="Sistema">
                    <option value="">Todos os sistemas</option>

                    @foreach ($this->systems as $system)
                        <option value="{{ $system->id }}" wire:key="entity-system-filter-{{ $system->id }}">
                            {{ $system->name }}
                        </option>
                    @endforeach
                </flux:select>

                <div class="flex items-end">
                    <flux:button variant="filled" type="button" wire:click="clearFilters" :disabled="! $this->hasActiveFilters">
                        Limpar filtros
                    </flux:button>
                </div>
            </div>

            <div class="flex flex-wrap items-end justify-start gap-2 xl:justify-end">
                @if ($this->entities->count() > 0)
                    <flux:button variant="filled" type="button" wire:click="selectVisibleEntities">
                        Selecionar página
                    </flux:button>
                @endif

                @if (count($selectedIds) > 0)
                    <flux:badge color="zinc">{{ count($selectedIds) }} selecionado(s)</flux:badge>

                    @if ($scope === 'trashed')
                        <flux:button variant="primary" type="button" wire:click="restoreSelected">
                            Restaurar selecionadas
                        </flux:button>
                    @else
                        <flux:button variant="danger" type="button" wire:click="archiveSelected">
                            Arquivar selecionadas
                        </flux:button>
                    @endif

                    <flux:button variant="filled" type="button" wire:click="clearSelection">
                        Limpar seleção
                    </flux:button>
                @endif
            </div>
        </div>

        <div class="mb-6 space-y-1">
            <flux:heading>{{ $scope === 'trashed' ? 'Entidades arquivadas' : 'Entidades cadastradas' }}</flux:heading>
            <flux:subheading>
                {{ $scope === 'trashed'
                    ? 'Restaure entidades para reativar seus monitores ou exclua-as permanentemente.'
                    : 'Cada entidade pertence a um sistema e aponta para uma URL base própria.' }}
            </flux:subheading>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column></flux:table.column>
                <flux:table.column>Sistema</flux:table.column>
                <flux:table.column>Entidade</flux:table.column>
                <flux:table.column>URL base</flux:table.column>
                <flux:table.column align="end">Ações</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->entities as $entity)
                    <flux:table.row :key="$entity->id">
                        <flux:table.cell>
                            <label class="sr-only" for="entity-select-{{ $entity->id }}">Selecionar entidade</label>
                            <input
                                id="entity-select-{{ $entity->id }}"
                                type="checkbox"
                                wire:model.live="selectedIds"
                                value="{{ $entity->id }}"
                                class="h-4 w-4 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-500 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white"
                            >
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="space-y-1">
                                <flux:badge color="sky">{{ $entity->system->name }}</flux:badge>

                                @if ($scope === 'trashed' && $entity->deleted_at)
                                    <flux:text>Arquivada em {{ $entity->deleted_at->format('d/m/Y H:i:s') }}</flux:text>
                                @endif
                            </div>
                        </flux:table.cell>
                        <flux:table.cell variant="strong">{{ $entity->name }}</flux:table.cell>
                        <flux:table.cell>
                            <a
                                href="{{ $entity->url }}"
                                target="_blank"
                                rel="noreferrer"
                                class="text-zinc-600 underline decoration-zinc-300 underline-offset-4 hover:text-zinc-900 dark:text-zinc-300 dark:decoration-zinc-600 dark:hover:text-white"
                            >
                                {{ $entity->url }}
                            </a>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-2">
                                @if ($scope === 'trashed')
                                    @can('restore', $entity)
                                        <flux:button variant="primary" type="button" wire:click="openRestoreModal({{ $entity->id }})">
                                            Restaurar
                                        </flux:button>
                                    @endcan

                                    @can('forceDelete', $entity)
                                        <flux:button variant="danger" type="button" wire:click="openForceDeleteModal({{ $entity->id }})">
                                            Excluir permanente
                                        </flux:button>
                                    @endcan
                                @else
                                    @can('update', $entity)
                                        <flux:button variant="filled" type="button" wire:click="openEditModal({{ $entity->id }})">
                                            Editar
                                        </flux:button>
                                    @endcan

                                    @can('delete', $entity)
                                        <flux:button variant="danger" type="button" wire:click="openDeleteModal({{ $entity->id }})">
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
                            {{ $scope === 'trashed' ? 'Nenhuma entidade arquivada.' : 'Nenhuma entidade cadastrada ainda.' }}
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>

        @if ($this->entities->hasPages())
            <div class="mt-6">
                <flux:pagination :paginator="$this->entities" />
            </div>
        @endif
    </div>

    <livewire:entities.form-modal wire:key="entities-form-modal" />
    <livewire:entities.delete-modal wire:key="entities-delete-modal" />
</section>
