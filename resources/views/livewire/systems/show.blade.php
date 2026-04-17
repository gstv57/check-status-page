@php use App\Enums\MonitorRunStatus; @endphp

<section class="w-full space-y-6" wire:poll.10s>
    <div class="space-y-4">
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route('systems.index')" wire:navigate>Sistemas</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ $system->name }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div class="space-y-1">
                <flux:heading size="xl">{{ $system->name }}</flux:heading>
                <flux:subheading>
                    Centralize rotas, entidades, monitores, execuções e auditoria dentro do contexto deste sistema.
                </flux:subheading>
            </div>

            <div class="flex flex-wrap gap-2">
                <flux:button variant="filled" :href="route('systems.index')" wire:navigate>
                    Voltar para sistemas
                </flux:button>

                @can('update', $system)
                    <flux:button variant="primary" type="button" wire:click="openEditSystemModal">
                        Editar sistema
                    </flux:button>
                @endcan
            </div>
        </div>
    </div>

    @if ($this->summaryCards !== [])
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
            @foreach ($this->summaryCards as $card)
                <article
                    class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900"
                    wire:key="system-summary-{{ $card['label'] }}"
                >
                    <div class="space-y-3">
                        <flux:badge :color="$card['color']">{{ $card['label'] }}</flux:badge>
                        <div class="text-3xl font-semibold text-zinc-900 dark:text-white">{{ $card['value'] }}</div>
                        <flux:text>{{ $card['meta'] }}</flux:text>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
            <div class="space-y-2">
                <flux:heading size="sm">Navegação do sistema</flux:heading>

                <flux:button.group>
                    @foreach ($this->tabs as $tabOption)
                        <flux:button
                            :href="$this->tabUrl($tabOption['key'])"
                            wire:navigate
                            :variant="$tab === $tabOption['key'] ? 'primary' : 'filled'"
                            wire:key="system-tab-{{ $tabOption['key'] }}"
                        >
                            {{ $tabOption['label'] }}
                        </flux:button>
                    @endforeach
                </flux:button.group>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($tab === 'routes')
                    @can('viewAny', \App\Models\SystemRoute::class)
                        <flux:button variant="filled" type="button" wire:click="exportRoutesJson">
                            Exportar JSON
                        </flux:button>
                    @endcan

                    @can('import', \App\Models\SystemRoute::class)
                        <flux:button variant="filled" type="button" wire:click="openImportRoutesModal">
                            Importar JSON
                        </flux:button>
                    @endcan

                    @can('create', \App\Models\SystemRoute::class)
                        <flux:button variant="primary" type="button" wire:click="openCreateRouteModal">
                            Nova rota
                        </flux:button>
                    @endcan
                @elseif ($tab === 'entities')
                    @can('create', \App\Models\Entity::class)
                        <flux:button variant="primary" type="button" wire:click="openCreateEntityModal">
                            Nova entidade
                        </flux:button>
                    @endcan
                @elseif ($tab === 'monitors')
                    @can('create', \App\Models\Monitor::class)
                        <flux:button variant="primary" type="button" wire:click="openCreateMonitorModal">
                            Novo monitor
                        </flux:button>
                    @endcan
                @elseif ($tab === 'audits')
                    <flux:button variant="filled" :href="route('audits.index')" wire:navigate>
                        Auditoria global
                    </flux:button>
                @endif

                @if ($this->supportsScopeToggle)
                        <flux:button.group>
                        <flux:button
                            :href="$this->scopeUrl('active')"
                            wire:navigate
                            :variant="$scope === 'active' ? 'primary' : 'filled'"
                        >
                            Ativos
                        </flux:button>

                        <flux:button
                            :href="$this->scopeUrl('trashed')"
                            wire:navigate
                            :variant="$scope === 'trashed' ? 'primary' : 'filled'"
                        >
                            Lixeira
                        </flux:button>
                    </flux:button.group>
                @endif
            </div>
        </div>
    </div>

    @if ($tab === 'routes')
        <div class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="mb-6 grid gap-4 xl:grid-cols-[minmax(0,1fr)_auto]">
                <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_auto]">
                    <flux:input
                        wire:model.live.debounce.350ms="routeSearch"
                        label="Buscar rota"
                        placeholder="Nome da rota ou path"
                    />

                    <div class="flex items-end">
                        <flux:button variant="filled" type="button" wire:click="$set('routeSearch', '')" :disabled="$routeSearch === ''">
                            Limpar busca
                        </flux:button>
                    </div>
                </div>

                <div class="flex flex-wrap items-end justify-start gap-2 xl:justify-end">
                    @if ($this->routes->count() > 0)
                        <flux:button variant="filled" type="button" wire:click="selectVisibleRoutes">
                            Selecionar página
                        </flux:button>
                    @endif

                    @if (count($selectedRouteIds) > 0)
                        <flux:badge color="zinc">{{ count($selectedRouteIds) }} selecionada(s)</flux:badge>

                        @if ($scope === 'trashed')
                            <flux:button variant="primary" type="button" wire:click="restoreSelectedRoutes">
                                Restaurar selecionadas
                            </flux:button>
                        @else
                            <flux:button variant="danger" type="button" wire:click="archiveSelectedRoutes">
                                Arquivar selecionadas
                            </flux:button>
                        @endif

                        <flux:button variant="filled" type="button" wire:click="clearRouteSelection">
                            Limpar seleção
                        </flux:button>
                    @endif
                </div>
            </div>

            <div class="mb-6 space-y-1">
                <flux:heading>{{ $scope === 'trashed' ? 'Rotas arquivadas' : 'Rotas cadastradas' }}</flux:heading>
                <flux:subheading>
                    {{ $scope === 'trashed'
                        ? 'Restaure rotas arquivadas ou exclua-as permanentemente.'
                        : 'Veja rapidamente todos os paths monitoráveis vinculados a este sistema.' }}
                </flux:subheading>
            </div>

            <flux:table>
                <flux:table.columns>
                    <flux:table.column></flux:table.column>
                    <flux:table.column>Nome</flux:table.column>
                    <flux:table.column>Path</flux:table.column>
                    <flux:table.column align="end">Ações</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($this->routes as $route)
                        <flux:table.row :key="$route->id">
                            <flux:table.cell>
                                <label class="sr-only" for="system-route-select-{{ $route->id }}">Selecionar rota</label>
                                <input
                                    id="system-route-select-{{ $route->id }}"
                                    type="checkbox"
                                    wire:model.live="selectedRouteIds"
                                    value="{{ $route->id }}"
                                    class="h-4 w-4 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-500 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white"
                                >
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="space-y-1">
                                    <div class="font-medium text-zinc-900 dark:text-white">{{ $route->name }}</div>

                                    @if ($scope === 'trashed' && $route->deleted_at)
                                        <flux:text>Arquivada em {{ $route->deleted_at->format('d/m/Y H:i:s') }}</flux:text>
                                    @endif
                                </div>
                            </flux:table.cell>
                            <flux:table.cell><code>{{ $route->path }}</code></flux:table.cell>
                            <flux:table.cell align="end">
                                <div class="flex flex-wrap justify-end gap-2">
                                    @if ($scope === 'trashed')
                                        @can('restore', $route)
                                            <flux:button variant="primary" type="button" wire:click="openRestoreRouteModal({{ $route->id }})">
                                                Restaurar
                                            </flux:button>
                                        @endcan

                                        @can('forceDelete', $route)
                                            <flux:button variant="danger" type="button" wire:click="openForceDeleteRouteModal({{ $route->id }})">
                                                Excluir permanente
                                            </flux:button>
                                        @endcan
                                    @else
                                        @can('update', $route)
                                            <flux:button variant="filled" type="button" wire:click="openEditRouteModal({{ $route->id }})">
                                                Editar
                                            </flux:button>
                                        @endcan

                                        @can('delete', $route)
                                            <flux:button variant="danger" type="button" wire:click="openDeleteRouteModal({{ $route->id }})">
                                                Arquivar
                                            </flux:button>
                                        @endcan
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="4">
                                {{ $scope === 'trashed' ? 'Nenhuma rota arquivada para este sistema.' : 'Nenhuma rota cadastrada para este sistema ainda.' }}
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if ($this->routes->hasPages())
                <div class="mt-6">
                    <flux:pagination :paginator="$this->routes" />
                </div>
            @endif
        </div>
    @elseif ($tab === 'entities')
        <div class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="mb-6 space-y-1">
                <flux:heading>{{ $scope === 'trashed' ? 'Entidades arquivadas' : 'Entidades cadastradas' }}</flux:heading>
                <flux:subheading>
                    {{ $scope === 'trashed'
                        ? 'As entidades arquivadas preservam o vínculo com o sistema e com seus monitores.'
                        : 'Cada entidade usa este sistema como catálogo principal de rotas e URL base.' }}
                </flux:subheading>
            </div>

            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Entidade</flux:table.column>
                    <flux:table.column>URL base</flux:table.column>
                    <flux:table.column>Monitores</flux:table.column>
                    <flux:table.column align="end">Ações</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($this->entities as $entity)
                        <flux:table.row :key="$entity->id">
                            <flux:table.cell>
                                <div class="space-y-1">
                                    <div class="font-medium text-zinc-900 dark:text-white">{{ $entity->name }}</div>

                                    @if ($scope === 'trashed' && $entity->deleted_at)
                                        <flux:text>Arquivada em {{ $entity->deleted_at->format('d/m/Y H:i:s') }}</flux:text>
                                    @endif
                                </div>
                            </flux:table.cell>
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
                            <flux:table.cell>
                                <flux:badge color="emerald">{{ $entity->monitors_count }} monitor(es)</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <div class="flex flex-wrap justify-end gap-2">
                                    @if ($scope === 'trashed')
                                        @can('restore', $entity)
                                            <flux:button variant="primary" type="button" wire:click="openRestoreEntityModal({{ $entity->id }})">
                                                Restaurar
                                            </flux:button>
                                        @endcan

                                        @can('forceDelete', $entity)
                                            <flux:button variant="danger" type="button" wire:click="openForceDeleteEntityModal({{ $entity->id }})">
                                                Excluir permanente
                                            </flux:button>
                                        @endcan
                                    @else
                                        @can('update', $entity)
                                            <flux:button variant="filled" type="button" wire:click="openEditEntityModal({{ $entity->id }})">
                                                Editar
                                            </flux:button>
                                        @endcan

                                        @can('delete', $entity)
                                            <flux:button variant="danger" type="button" wire:click="openDeleteEntityModal({{ $entity->id }})">
                                                Arquivar
                                            </flux:button>
                                        @endcan
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="4">
                                {{ $scope === 'trashed' ? 'Nenhuma entidade arquivada para este sistema.' : 'Nenhuma entidade cadastrada para este sistema ainda.' }}
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    @elseif ($tab === 'monitors')
        <div class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="mb-6 space-y-1">
                <flux:heading>{{ $scope === 'trashed' ? 'Monitores arquivados' : 'Monitores cadastrados' }}</flux:heading>
                <flux:subheading>
                    {{ $scope === 'trashed'
                        ? 'Monitores arquivados preservam o histórico até uma exclusão permanente.'
                        : 'Monitores herdam o catálogo de rotas deste sistema e podem ser executados sob demanda.' }}
                </flux:subheading>
            </div>

            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Monitor</flux:table.column>
                    <flux:table.column>Entidade</flux:table.column>
                    <flux:table.column>Agendamento</flux:table.column>
                    <flux:table.column>Última execução</flux:table.column>
                    <flux:table.column align="end">Ações</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($this->monitors as $monitor)
                        <flux:table.row :key="$monitor->id">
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
                                    <flux:text>{{ $monitor->schedule_type->label() }}</flux:text>
                                    <flux:text>{{ $monitor->intervalLabel() }}</flux:text>
                                </div>
                            </flux:table.cell>

                            <flux:table.cell>
                                @if ($monitor->latestRun)
                                    <div class="space-y-1">
                                        <flux:badge :color="$monitor->latestRun->status->badgeColor()">
                                            {{ $monitor->latestRun->status->label() }}
                                        </flux:badge>
                                        <flux:text>{{ $monitor->latestRun->success_count }}/{{ $monitor->latestRun->total_routes }} rota(s) OK</flux:text>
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
                                            <flux:button variant="primary" type="button" wire:click="openRestoreMonitorModal({{ $monitor->id }})">
                                                Restaurar
                                            </flux:button>
                                        @endcan

                                        @can('forceDelete', $monitor)
                                            <flux:button variant="danger" type="button" wire:click="openForceDeleteMonitorModal({{ $monitor->id }})">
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
                                            <flux:button variant="filled" type="button" wire:click="openEditMonitorModal({{ $monitor->id }})">
                                                Editar
                                            </flux:button>
                                        @endcan

                                        @can('delete', $monitor)
                                            <flux:button variant="danger" type="button" wire:click="openDeleteMonitorModal({{ $monitor->id }})">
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
                                {{ $scope === 'trashed' ? 'Nenhum monitor arquivado para este sistema.' : 'Nenhum monitor cadastrado para este sistema ainda.' }}
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    @elseif ($tab === 'runs')
        <div class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="mb-6 space-y-1">
                <flux:heading>Execuções recentes</flux:heading>
                <flux:subheading>
                    Acompanhe as últimas execuções relacionadas às entidades e monitores deste sistema.
                </flux:subheading>
            </div>

            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Monitor</flux:table.column>
                    <flux:table.column>Entidade</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Início</flux:table.column>
                    <flux:table.column>Resumo</flux:table.column>
                    <flux:table.column align="end">Ações</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($this->runs as $run)
                        <flux:table.row :key="$run->id">
                            <flux:table.cell>
                                <div class="space-y-1">
                                    <div class="font-medium text-zinc-900 dark:text-white">{{ $run->monitor->name }}</div>

                                    @if ($run->monitor->trashed())
                                        <flux:badge color="amber">Arquivado</flux:badge>
                                    @endif
                                </div>
                            </flux:table.cell>

                            <flux:table.cell>
                                <div class="space-y-1">
                                    <flux:text>{{ $run->monitor->entity->name }}</flux:text>
                                    <flux:badge color="sky">{{ $run->monitor->entity->system->name }}</flux:badge>
                                </div>
                            </flux:table.cell>

                            <flux:table.cell>
                                <div class="space-y-1">
                                    <flux:badge :color="$run->status->badgeColor()">{{ $run->status->label() }}</flux:badge>

                                    @if ($run->error_message)
                                        <flux:text>{{ $run->error_message }}</flux:text>
                                    @endif
                                </div>
                            </flux:table.cell>

                            <flux:table.cell>
                                <div class="space-y-1">
                                    <flux:text>{{ $run->started_at->format('d/m/Y H:i:s') }}</flux:text>
                                    <flux:text>{{ $run->started_at->diffForHumans() }}</flux:text>
                                </div>
                            </flux:table.cell>

                            <flux:table.cell>
                                <div class="space-y-1">
                                    <flux:text>{{ $run->success_count }}/{{ $run->total_routes }} rota(s) OK</flux:text>
                                    <flux:text>{{ $run->failure_count }} falha(s)</flux:text>
                                </div>
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <flux:button
                                    variant="filled"
                                    :href="route('monitor-runs.show', ['monitorRun' => $run->id])"
                                    wire:navigate
                                >
                                    Detalhes
                                </flux:button>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6">
                                Nenhuma execução encontrada para este sistema.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    @elseif ($tab === 'audits')
        <div class="space-y-4">
            <div class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="space-y-1">
                    <flux:heading>Auditoria do sistema</flux:heading>
                    <flux:subheading>
                        O contexto abaixo reúne eventos do próprio sistema e de seus registros dependentes.
                    </flux:subheading>
                </div>
            </div>

            @forelse ($this->audits as $audit)
                @php($changes = $this->changeSummaries($audit, 4))
                @php($modifiedCount = $this->modifiedCount($audit))

                <article class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="space-y-3">
                            <div class="flex flex-wrap gap-2">
                                <flux:badge :color="$this->eventColor($audit->event)">
                                    {{ $this->eventLabel($audit->event) }}
                                </flux:badge>

                                <flux:badge color="zinc">
                                    {{ $this->auditableTypeLabel($audit->auditable_type) }}
                                </flux:badge>
                            </div>

                            <div class="space-y-1">
                                <flux:heading>{{ $this->auditableLabel($audit) }}</flux:heading>
                                <flux:subheading>
                                    {{ $this->auditableTypeLabel($audit->auditable_type) }} #{{ $audit->auditable_id }}
                                    por {{ $audit->user?->name ?? 'Sistema' }}
                                </flux:subheading>
                            </div>
                        </div>

                        <div class="text-sm text-zinc-500 dark:text-zinc-400">
                            {{ $audit->created_at?->format('d/m/Y H:i:s') }}
                        </div>
                    </div>

                    <div class="mt-4 space-y-3">
                        @if ($changes !== [])
                            @foreach ($changes as $change)
                                <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-700 dark:bg-zinc-800/70">
                                    <div class="font-medium text-zinc-900 dark:text-white">{{ $change['attribute'] }}</div>
                                    <div class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Antes: {{ $change['old'] }}</div>
                                    <div class="text-sm text-zinc-600 dark:text-zinc-300">Depois: {{ $change['new'] }}</div>
                                </div>
                            @endforeach

                            @if ($modifiedCount > count($changes))
                                <flux:text>+ {{ $modifiedCount - count($changes) }} alteração(ões) adicional(is).</flux:text>
                            @endif
                        @else
                            <flux:text>Evento registrado sem diff detalhado de atributos.</flux:text>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-zinc-300 bg-white p-8 text-center shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading>Nenhum evento encontrado</flux:heading>
                    <flux:subheading>
                        Nenhum registro auditado foi encontrado para este sistema até o momento.
                    </flux:subheading>
                </div>
            @endforelse
        </div>
    @endif

    <livewire:systems.form-modal wire:key="system-detail-form-modal" />
    <livewire:system-routes.form-modal wire:key="system-detail-routes-form-modal" />
    <livewire:system-routes.import-modal wire:key="system-detail-routes-import-modal" />
    <livewire:system-routes.delete-modal wire:key="system-detail-routes-delete-modal" />
    <livewire:entities.form-modal wire:key="system-detail-entities-form-modal" />
    <livewire:entities.delete-modal wire:key="system-detail-entities-delete-modal" />
    <livewire:monitors.form-modal wire:key="system-detail-monitors-form-modal" />
    <livewire:monitors.delete-modal wire:key="system-detail-monitors-delete-modal" />
</section>
