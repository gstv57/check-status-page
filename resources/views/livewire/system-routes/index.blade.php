<section class="w-full space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div class="space-y-1">
            <flux:heading size="xl">Rotas do sistema</flux:heading>
            <flux:subheading>Gerencie os caminhos monitoráveis de <strong>{{ $system->name }}</strong>.</flux:subheading>
        </div>

        <div class="flex flex-wrap gap-2">
            @can('viewAny', \App\Models\System::class)
                <flux:button variant="filled" :href="route('systems.show', ['system' => $system, 'tab' => 'routes'])" wire:navigate>
                    Voltar para o sistema
                </flux:button>
            @endcan

            @can('import', \App\Models\SystemRoute::class)
                <flux:button variant="filled" type="button" wire:click="openImportModal">
                    Importar JSON
                </flux:button>
            @endcan

            @can('create', \App\Models\SystemRoute::class)
                <flux:button variant="primary" type="button" wire:click="openCreateModal">
                    Nova rota
                </flux:button>
            @endcan
        </div>
    </div>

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
        <div class="mb-6 space-y-1">
            <flux:heading>{{ $scope === 'trashed' ? 'Rotas arquivadas' : 'Rotas cadastradas' }}</flux:heading>
            <flux:subheading>
                {{ $scope === 'trashed'
                    ? 'Restaure rotas arquivadas ou exclua-as permanentemente.'
                    : 'Os dados do <code>rotas.json</code> continuam sendo carregados pelo seeder inicial deste sistema base.' }}
            </flux:subheading>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>Nome</flux:table.column>
                <flux:table.column>Path</flux:table.column>
                <flux:table.column align="end">Ações</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->routes as $route)
                    <flux:table.row :key="$route->id">
                        <flux:table.cell>
                            <div class="space-y-1">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $route->name }}</div>

                                @if ($scope === 'trashed' && $route->deleted_at)
                                    <flux:text>Arquivada em {{ $route->deleted_at->format('d/m/Y H:i:s') }}</flux:text>
                                @endif
                            </div>
                        </flux:table.cell>
                        <flux:table.cell>
                            <code>{{ $route->path }}</code>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-2">
                                @if ($scope === 'trashed')
                                    @can('restore', $route)
                                        <flux:button variant="primary" type="button" wire:click="openRestoreModal({{ $route->id }})">
                                            Restaurar
                                        </flux:button>
                                    @endcan

                                    @can('forceDelete', $route)
                                        <flux:button variant="danger" type="button" wire:click="openForceDeleteModal({{ $route->id }})">
                                            Excluir permanente
                                        </flux:button>
                                    @endcan
                                @else
                                    @can('update', $route)
                                        <flux:button variant="filled" type="button" wire:click="openEditModal({{ $route->id }})">
                                            Editar
                                        </flux:button>
                                    @endcan

                                    @can('delete', $route)
                                        <flux:button variant="danger" type="button" wire:click="openDeleteModal({{ $route->id }})">
                                            Arquivar
                                        </flux:button>
                                    @endcan
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="3">
                            {{ $scope === 'trashed' ? 'Nenhuma rota arquivada para este sistema.' : 'Nenhuma rota cadastrada para este sistema ainda.' }}
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <livewire:system-routes.form-modal wire:key="system-routes-form-modal" />
    <livewire:system-routes.import-modal wire:key="system-routes-import-modal" />
    <livewire:system-routes.delete-modal wire:key="system-routes-delete-modal" />
</section>
