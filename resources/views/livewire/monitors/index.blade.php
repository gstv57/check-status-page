@php use App\Enums\MonitorRunStatus; @endphp

<section class="w-full space-y-6" wire:poll.10s>
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div class="space-y-1">
            <flux:heading size="xl">Monitoramentos</flux:heading>
            <flux:subheading>Configure verificações manuais ou recorrentes para cada entidade cadastrada.</flux:subheading>
        </div>

        <div class="flex flex-wrap gap-2">
            @can('viewAny', \App\Models\MonitorRun::class)
                <flux:button variant="filled" :href="route('monitor-runs.index')" wire:navigate>
                    Ver execuções
                </flux:button>
            @endcan

            @can('create', \App\Models\Monitor::class)
                <flux:button
                    variant="primary"
                    type="button"
                    wire:click="openCreateModal"
                    :disabled="$this->entities->isEmpty()"
                >
                    Novo monitor
                </flux:button>
            @endcan
        </div>
    </div>

    @if ($this->entities->isEmpty())
        <flux:callout
            variant="warning"
            icon="exclamation-circle"
            heading="Cadastre uma entidade primeiro"
            text="Os monitores dependem de uma entidade para definir a URL base e o sistema de rotas."
        />
    @endif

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
            <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_220px_260px_auto]">
                <flux:input
                    wire:model.live.debounce.350ms="search"
                    label="Buscar monitor"
                    placeholder="Nome do monitor ou entidade"
                />

                <flux:select wire:model.live="systemId" label="Sistema">
                    <option value="">Todos os sistemas</option>

                    @foreach ($this->systems as $system)
                        <option value="{{ $system->id }}" wire:key="monitor-system-filter-{{ $system->id }}">
                            {{ $system->name }}
                        </option>
                    @endforeach
                </flux:select>

                <flux:select wire:model.live="entityId" label="Entidade">
                    <option value="">Todas as entidades</option>

                    @foreach ($this->filterEntities as $entity)
                        <option value="{{ $entity->id }}" wire:key="monitor-entity-filter-{{ $entity->id }}">
                            {{ $entity->name }}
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
                @if ($this->monitors->count() > 0)
                    <flux:button variant="filled" type="button" wire:click="selectVisibleMonitors">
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
            <flux:heading>{{ $scope === 'trashed' ? 'Monitores arquivados' : 'Monitores cadastrados' }}</flux:heading>
            <flux:subheading>
                {{ $scope === 'trashed'
                    ? 'Monitores arquivados preservam o histórico até uma exclusão permanente.'
                    : 'Cada monitor pode testar em produção ou localmente e guardar o histórico das execuções.' }}
            </flux:subheading>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column></flux:table.column>
                <flux:table.column>Monitor</flux:table.column>
                <flux:table.column>Entidade</flux:table.column>
                <flux:table.column>Cenário</flux:table.column>
                <flux:table.column>Agendamento</flux:table.column>
                <flux:table.column>Próxima execução</flux:table.column>
                <flux:table.column>Última execução</flux:table.column>
                <flux:table.column align="end">Ações</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->monitors as $monitor)
                    <flux:table.row :key="$monitor->id">
                        <flux:table.cell>
                            <label class="sr-only" for="monitor-select-{{ $monitor->id }}">Selecionar monitor</label>
                            <input
                                id="monitor-select-{{ $monitor->id }}"
                                type="checkbox"
                                wire:model.live="selectedIds"
                                value="{{ $monitor->id }}"
                                class="h-4 w-4 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-500 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white"
                            >
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="space-y-1">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $monitor->name }}</div>
                                <flux:text>
                                    {{ $scope === 'trashed'
                                        ? 'Arquivado em '.$monitor->deleted_at?->format('d/m/Y H:i:s')
                                        : ($monitor->is_active ? 'Ativo' : 'Inativo') }}
                                </flux:text>
                            </div>
                        </flux:table.cell>

                        <flux:table.cell>
                            <div class="space-y-1">
                                <flux:text>{{ $monitor->entity->name }}</flux:text>
                                <flux:badge color="sky">{{ $monitor->entity->system->name }}</flux:badge>
                            </div>
                        </flux:table.cell>

                        <flux:table.cell>
                            <div class="space-y-1">
                                <flux:badge :color="$monitor->mode->value === 'local' ? 'amber' : 'emerald'">
                                    {{ $monitor->mode->label() }}
                                </flux:badge>

                                <flux:text>{{ $monitor->routeScopeLabel() }}</flux:text>

                                <flux:text>
                                    {{ $monitor->mode->value === 'local' ? ($monitor->local_base_url ?: 'Sem URL local') : $monitor->entity->url }}
                                </flux:text>
                            </div>
                        </flux:table.cell>

                        <flux:table.cell>
                            <div class="space-y-1">
                                <flux:text>{{ $monitor->schedule_type->label() }}</flux:text>
                                <flux:text>{{ $monitor->intervalLabel() }}</flux:text>
                            </div>
                        </flux:table.cell>

                        <flux:table.cell>
                            @if ($monitor->next_run_at)
                                <div class="space-y-1">
                                    <flux:text>{{ $monitor->next_run_at->format('d/m/Y H:i:s') }}</flux:text>
                                    <flux:text>{{ $monitor->next_run_at->diffForHumans() }}</flux:text>
                                </div>
                            @else
                                <flux:text>-</flux:text>
                            @endif
                        </flux:table.cell>

                        <flux:table.cell>
                            @if ($monitor->latestRun)
                                <div class="space-y-1">
                                    <flux:badge :color="$monitor->latestRun->status->badgeColor()">
                                        {{ $monitor->latestRun->status->label() }}
                                    </flux:badge>
                                    <flux:text>
                                        {{ $monitor->latestRun->success_count }}/{{ $monitor->latestRun->total_routes }} rota(s) OK
                                    </flux:text>
                                    <flux:text>{{ $monitor->latestRun->started_at->format('d/m/Y H:i:s') }}</flux:text>
                                </div>
                            @else
                                <flux:text>Nunca executado</flux:text>
                            @endif
                        </flux:table.cell>

                        <flux:table.cell align="end">
                            <div class="flex flex-wrap justify-end gap-2">
                                @can('viewAny', \App\Models\MonitorRun::class)
                                    <flux:button
                                        variant="filled"
                                        :href="route('monitor-runs.index', ['monitor' => $monitor->id])"
                                        wire:navigate
                                    >
                                        Histórico
                                    </flux:button>
                                @endcan

                                @if ($scope === 'trashed')
                                    @can('restore', $monitor)
                                        <flux:button variant="primary" type="button" wire:click="openRestoreModal({{ $monitor->id }})">
                                            Restaurar
                                        </flux:button>
                                    @endcan

                                    @can('forceDelete', $monitor)
                                        <flux:button variant="danger" type="button" wire:click="openForceDeleteModal({{ $monitor->id }})">
                                            Excluir permanente
                                        </flux:button>
                                    @endcan
                                @else
                                    @can('run', $monitor)
                                        <flux:button
                                            variant="primary"
                                            type="button"
                                            wire:click="runNow({{ $monitor->id }})"
                                            :disabled="$monitor->latestRun?->status === MonitorRunStatus::Running"
                                        >
                                            Rodar agora
                                        </flux:button>
                                    @endcan

                                    @can('update', $monitor)
                                        <flux:button variant="filled" type="button" wire:click="openEditModal({{ $monitor->id }})">
                                            Editar
                                        </flux:button>
                                    @endcan

                                    @can('delete', $monitor)
                                        <flux:button variant="danger" type="button" wire:click="openDeleteModal({{ $monitor->id }})">
                                            Arquivar
                                        </flux:button>
                                    @endcan
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="8">
                            {{ $scope === 'trashed' ? 'Nenhum monitor arquivado.' : 'Nenhum monitor cadastrado ainda.' }}
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>

        @if ($this->monitors->hasPages())
            <div class="mt-6">
                <flux:pagination :paginator="$this->monitors" />
            </div>
        @endif
    </div>

    <livewire:monitors.form-modal wire:key="monitors-form-modal" />
    <livewire:monitors.delete-modal wire:key="monitors-delete-modal" />
</section>
