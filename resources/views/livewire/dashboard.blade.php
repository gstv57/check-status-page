@php use App\Enums\MonitorRunStatus; @endphp
@php use Illuminate\Support\Carbon; @endphp

<div class="space-y-6">
    <div class="rounded-lg border border-zinc-200 bg-white px-4 py-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_220px_260px_auto]">
            <div class="space-y-1">
                <flux:heading size="lg">Observabilidade operacional</flux:heading>
                <flux:text>Filtre o dashboard por sistema e entidade para analisar falhas, lentidão e alertas no recorte certo.</flux:text>
            </div>

            <flux:select wire:model.live="systemId" label="Sistema">
                <option value="">Todos os sistemas</option>

                @foreach ($this->systems as $system)
                    <option value="{{ $system->id }}" wire:key="dashboard-system-filter-{{ $system->id }}">
                        {{ $system->name }}
                    </option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="entityId" label="Entidade">
                <option value="">Todas as entidades</option>

                @foreach ($this->filterEntities as $entity)
                    <option value="{{ $entity->id }}" wire:key="dashboard-entity-filter-{{ $entity->id }}">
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
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
        <div class="rounded-lg border border-zinc-200 bg-white px-4 py-3 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Monitores ativos</flux:text>
            <p class="mt-0.5 text-2xl font-bold text-zinc-900 dark:text-white">{{ $this->activeMonitorsCount }}</p>
        </div>

        <div class="rounded-lg border border-zinc-200 bg-white px-4 py-3 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Taxa de sucesso (30 dias)</flux:text>
            @if ($this->globalSuccessRate !== null)
                <p class="mt-0.5 text-2xl font-bold {{ $this->globalSuccessRate >= 95 ? 'text-emerald-600' : ($this->globalSuccessRate >= 80 ? 'text-amber-500' : 'text-rose-500') }}">
                    {{ $this->globalSuccessRate }}%
                </p>
            @else
                <p class="mt-0.5 text-2xl font-bold text-zinc-400">—</p>
            @endif
        </div>

        <div class="rounded-lg border border-zinc-200 bg-white px-4 py-3 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Tempo médio de resposta</flux:text>
            @if ($this->averageResponseTimeMs !== null)
                <p class="mt-0.5 text-2xl font-bold text-zinc-900 dark:text-white">
                    {{ $this->averageResponseTimeMs >= 1000
                        ? number_format($this->averageResponseTimeMs / 1000, 1) . ' s'
                        : $this->averageResponseTimeMs . ' ms' }}
                </p>
            @else
                <p class="mt-0.5 text-2xl font-bold text-zinc-400">—</p>
            @endif
        </div>

        <div class="rounded-lg border border-zinc-200 bg-white px-4 py-3 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Rotas cadastradas</flux:text>
            <p class="mt-0.5 text-2xl font-bold text-zinc-900 dark:text-white">{{ $this->totalRoutes }}</p>
        </div>

        <div class="rounded-lg border border-zinc-200 bg-white px-4 py-3 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Verificações hoje</flux:text>
            <p class="mt-0.5 text-2xl font-bold text-zinc-900 dark:text-white">{{ number_format($this->checksToday) }}</p>
        </div>
    </div>

    @if ($this->httpStatusDistribution['total'] > 0)
        @php $distribution = $this->httpStatusDistribution; @endphp
        <div class="rounded-lg border border-zinc-200 bg-white px-4 py-3 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="mb-2 flex items-center justify-between">
                <flux:text class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Distribuição HTTP (30 dias)</flux:text>
                <flux:text class="text-xs text-zinc-400">{{ number_format($distribution['total']) }} respostas</flux:text>
            </div>

            <div class="flex h-3 w-full gap-px overflow-hidden rounded-full">
                @foreach ($distribution['segments'] as $segment)
                    @if ($segment['count'] > 0)
                        <div
                            class="{{ $segment['color'] }} transition-all"
                            style="width: {{ round(($segment['count'] / $distribution['total']) * 100, 1) }}%"
                            title="{{ $segment['label'] }}: {{ number_format($segment['count']) }}"
                        ></div>
                    @endif
                @endforeach
            </div>

            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1">
                @foreach ($distribution['segments'] as $segment)
                    @if ($segment['count'] > 0)
                        <div class="flex items-center gap-1.5">
                            <span class="size-2 rounded-full {{ $segment['color'] }}"></span>
                            <flux:text class="text-xs text-zinc-500">{{ $segment['label'] }} <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ number_format($segment['count']) }}</span></flux:text>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    @if ($this->recentAlerts->isNotEmpty())
        <div>
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <flux:heading size="sm" class="font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Alertas recentes</flux:heading>

                <div class="flex items-center gap-2">
                    @if ($this->unreadAlertsCount > 0)
                        <flux:badge color="rose">{{ $this->unreadAlertsCount }} não lido(s)</flux:badge>
                    @endif

                    <flux:button variant="filled" type="button" wire:click="markAllAlertsAsRead" :disabled="$this->unreadAlertsCount === 0">
                        Marcar tudo como lido
                    </flux:button>
                </div>
            </div>

            <div class="rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($this->recentAlerts as $alert)
                        @php
                            $data = $alert->data;
                            $alertIsUnread = $alert->read_at === null;
                        @endphp

                        <div
                            class="flex flex-col gap-3 px-4 py-3 md:flex-row md:items-start md:justify-between {{ $alertIsUnread ? 'bg-rose-50/60 dark:bg-rose-950/20' : '' }}"
                            wire:key="dashboard-alert-{{ $alert->id }}"
                        >
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <flux:badge color="{{ ($data['status'] ?? null) === MonitorRunStatus::Failed->value ? 'rose' : 'amber' }}">
                                        {{ $data['status_label'] }}
                                    </flux:badge>

                                    @if ($alertIsUnread)
                                        <flux:badge color="sky">Novo</flux:badge>
                                    @endif
                                </div>

                                <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $data['monitor_name'] }}</p>
                                <flux:text>{{ $data['message'] }}</flux:text>
                                <flux:text>{{ $data['system_name'] }} · {{ $data['entity_name'] }}</flux:text>
                                <flux:text>{{ $data['success_count'] }}/{{ $data['total_routes'] }} rota(s) OK · {{ $data['failure_count'] }} falha(s)</flux:text>
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                <flux:text class="text-xs text-zinc-400">
                                    {{ Carbon::parse($data['finished_at'] ?? $alert->created_at)->diffForHumans() }}
                                </flux:text>

                                <flux:button variant="filled" size="sm" :href="$data['monitor_run_url']" wire:navigate>
                                    Ver execução
                                </flux:button>

                                @if ($alertIsUnread)
                                    <flux:button variant="ghost" size="sm" type="button" wire:click="markAlertAsRead('{{ $alert->id }}')">
                                        Marcar como lido
                                    </flux:button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @if ($this->monitorCards->isNotEmpty())
        <div>
            <flux:heading size="sm" class="mb-3 font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Status por monitor</flux:heading>

            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($this->monitorCards as $card)
                    @php
                        /** @var \App\Models\Monitor $monitor */
                        $monitor = $card['monitor'];
                        $latestRun = $monitor->latestRun;
                        $sparkline = $card['sparkline'];
                        $sparklinePoints = $card['sparkline_points'];
                    @endphp

                    <div class="flex flex-col rounded-lg border border-zinc-200 bg-white px-4 py-3 dark:border-zinc-700 dark:bg-zinc-900">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-zinc-900 dark:text-white">{{ $monitor->name }}</p>
                                <flux:text class="truncate text-xs text-zinc-400">{{ $monitor->entity->name }}</flux:text>
                            </div>

                            @if ($latestRun)
                                <flux:badge size="sm" color="{{ $latestRun->status->badgeColor() }}">
                                    {{ $latestRun->status->label() }}
                                </flux:badge>
                            @else
                                <flux:badge size="sm" color="zinc">Sem execução</flux:badge>
                            @endif
                        </div>

                        <div class="my-2">
                            @if ($sparkline)
                                <svg viewBox="0 0 120 24" class="w-full" preserveAspectRatio="none" style="height:24px">
                                    @php
                                        $allGreen = collect($sparklinePoints)->every(fn ($point) => $point['success_pct'] >= 95);
                                        $hasRed = collect($sparklinePoints)->contains(fn ($point) => $point['success_pct'] < 80);
                                        $strokeColor = $allGreen ? '#10b981' : ($hasRed ? '#f43f5e' : '#f59e0b');
                                    @endphp
                                    <polyline
                                        points="{{ $sparkline }}"
                                        fill="none"
                                        stroke="{{ $strokeColor }}"
                                        stroke-width="2"
                                        stroke-linejoin="round"
                                        stroke-linecap="round"
                                    />
                                </svg>
                            @else
                                <div class="flex h-6 items-center justify-center rounded border border-dashed border-zinc-200 dark:border-zinc-700">
                                    <flux:text class="text-xs text-zinc-400">Sem dados</flux:text>
                                </div>
                            @endif
                        </div>

                        @if ($latestRun)
                            <div class="grid grid-cols-3 gap-1 border-t border-zinc-100 pt-2 dark:border-zinc-800">
                                <div>
                                    <flux:text class="text-xs text-zinc-400">Rotas OK</flux:text>
                                    <p class="text-xs font-semibold text-zinc-900 dark:text-white">
                                        {{ $latestRun->success_count ?? '—' }}/{{ $latestRun->total_routes ?? '—' }}
                                    </p>
                                </div>
                                <div>
                                    <flux:text class="text-xs text-zinc-400">Resp. média</flux:text>
                                    <p class="text-xs font-semibold text-zinc-900 dark:text-white">
                                        @if ($latestRun->average_response_time_ms !== null)
                                            {{ $latestRun->average_response_time_ms >= 1000
                                                ? number_format($latestRun->average_response_time_ms / 1000, 1) . ' s'
                                                : $latestRun->average_response_time_ms . ' ms' }}
                                        @else
                                            —
                                        @endif
                                    </p>
                                </div>
                                <div>
                                    <flux:text class="text-xs text-zinc-400">Última exec.</flux:text>
                                    <p class="text-xs font-semibold text-zinc-900 dark:text-white" title="{{ $latestRun->started_at?->format('d/m/Y H:i') }}">
                                        {{ $latestRun->started_at?->diffForHumans() ?? '—' }}
                                    </p>
                                </div>
                            </div>
                        @else
                            <div class="border-t border-zinc-100 pt-2 dark:border-zinc-800">
                                <flux:text class="text-xs text-zinc-400">Nenhuma execução registrada ainda.</flux:text>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if ($this->monitorUptimes->isNotEmpty() || $this->errorBreakdown->isNotEmpty())
        <div class="grid gap-4 md:grid-cols-2">
            @if ($this->monitorUptimes->isNotEmpty())
                <div>
                    <flux:heading size="sm" class="mb-3 font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Uptime por monitor (30 dias)</flux:heading>

                    <div class="rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            @foreach ($this->monitorUptimes as $row)
                                @php
                                    $uptime = $row['uptime'];
                                    $color = $uptime === null ? 'zinc' : ($uptime >= 99 ? 'emerald' : ($uptime >= 90 ? 'amber' : 'rose'));
                                @endphp
                                <div class="flex items-center gap-3 px-4 py-2">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $row['name'] }}</p>
                                        <flux:text class="text-xs text-zinc-400">{{ $row['entity'] }} · {{ $row['checks'] }} checks</flux:text>
                                    </div>
                                    <flux:badge size="sm" color="{{ $color }}">
                                        {{ $uptime !== null ? $uptime.'%' : '—' }}
                                    </flux:badge>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            @if ($this->errorBreakdown->isNotEmpty())
                <div>
                    <flux:heading size="sm" class="mb-3 font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Erros mais frequentes (30 dias)</flux:heading>

                    <div class="rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                        @php $maxErrors = $this->errorBreakdown->max('total'); @endphp
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            @foreach ($this->errorBreakdown as $error)
                                <div class="px-4 py-2">
                                    <div class="mb-1 flex items-center justify-between">
                                        <span class="text-sm font-medium text-zinc-900 dark:text-white">{{ $error['label'] }}</span>
                                        <span class="text-xs font-semibold text-rose-500">{{ $error['total'] }}</span>
                                    </div>
                                    <div class="h-1 rounded-full bg-zinc-100 dark:bg-zinc-800">
                                        <div
                                            class="h-1 rounded-full bg-rose-400"
                                            style="width: {{ $maxErrors > 0 ? round(($error['total'] / $maxErrors) * 100) : 0 }}%"
                                        ></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

    @if ($this->slowestRoutes->isNotEmpty() || $this->unstableRoutes->isNotEmpty() || $this->recentRuns->isNotEmpty() || $this->upcomingRuns->isNotEmpty())
        <div class="grid gap-4 xl:grid-cols-3">
            @if ($this->slowestRoutes->isNotEmpty())
                <div>
                    <flux:heading size="sm" class="mb-3 font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Rotas mais lentas (30 dias)</flux:heading>

                    <div class="rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            @foreach ($this->slowestRoutes as $index => $route)
                                @php $ms = (int) $route->avg_ms; @endphp
                                <div class="flex items-center gap-3 px-4 py-2">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-bold text-zinc-400 dark:bg-zinc-800">
                                        {{ $index + 1 }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $route->route_name }}</p>
                                        <flux:text class="truncate text-xs text-zinc-400">{{ $route->path }}</flux:text>
                                    </div>
                                    <span class="shrink-0 text-sm font-semibold {{ $ms >= 3000 ? 'text-rose-500' : ($ms >= 1000 ? 'text-amber-500' : 'text-zinc-600 dark:text-zinc-300') }}">
                                        {{ $ms >= 1000 ? number_format($ms / 1000, 1) . ' s' : $ms . ' ms' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            @if ($this->unstableRoutes->isNotEmpty())
                <div>
                    <flux:heading size="sm" class="mb-3 font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Rotas mais instáveis (30 dias)</flux:heading>

                    <div class="rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            @foreach ($this->unstableRoutes as $index => $route)
                                <div class="flex items-center gap-3 px-4 py-2">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-bold text-zinc-400 dark:bg-zinc-800">
                                        {{ $index + 1 }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $route->route_name }}</p>
                                        <flux:text class="truncate text-xs text-zinc-400">{{ $route->path }}</flux:text>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <p class="text-sm font-semibold {{ (float) $route->failure_rate >= 50 ? 'text-rose-500' : 'text-amber-500' }}">
                                            {{ $route->failure_rate }}%
                                        </p>
                                        <flux:text class="text-xs text-zinc-400">{{ $route->failures }}/{{ $route->checks }}</flux:text>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            @if ($this->recentRuns->isNotEmpty())
                <div>
                    <flux:heading size="sm" class="mb-3 font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Atividade recente</flux:heading>

                    <div class="rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            @foreach ($this->recentRuns as $run)
                                @php
                                    $duration = $run->finished_at && $run->started_at
                                        ? $run->started_at->diffInSeconds($run->finished_at)
                                        : null;
                                @endphp
                                <div class="flex items-center gap-3 px-4 py-2">
                                    <flux:badge size="sm" color="{{ $run->status->badgeColor() }}" class="shrink-0">
                                        {{ $run->status->label() }}
                                    </flux:badge>

                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">
                                            {{ $run->monitor->name }}
                                        </p>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-3">
                                        @if ($run->total_routes)
                                            <flux:text class="hidden text-xs text-zinc-400 sm:block">
                                                <span class="font-semibold {{ $run->failure_count > 0 ? 'text-rose-500' : 'text-emerald-600' }}">
                                                    {{ $run->success_count ?? 0 }}/{{ $run->total_routes }}
                                                </span>
                                            </flux:text>
                                        @endif

                                        @if ($duration !== null)
                                            <flux:text class="hidden text-xs text-zinc-400 sm:block">{{ $duration }}s</flux:text>
                                        @endif

                                        <flux:text class="text-xs text-zinc-400" title="{{ $run->started_at->format('d/m/Y H:i:s') }}">
                                            {{ $run->started_at->diffForHumans() }}
                                        </flux:text>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

    @if ($this->upcomingRuns->isNotEmpty())
        <div>
            <flux:heading size="sm" class="mb-3 font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Próximas execuções (24h)</flux:heading>

            <div class="rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($this->upcomingRuns as $monitor)
                        <div class="flex items-center justify-between gap-4 px-4 py-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $monitor->name }}</p>
                                <flux:text class="text-xs text-zinc-400">{{ $monitor->entity->name }}</flux:text>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $monitor->next_run_at->format('H:i') }}</p>
                                <flux:text class="text-xs text-zinc-400">{{ $monitor->next_run_at->diffForHumans() }}</flux:text>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @if ($this->monitorCards->isEmpty())
        <flux:callout
            variant="info"
            icon="information-circle"
            heading="Nenhum monitor cadastrado"
            text="Crie um monitor para começar a acompanhar o status das suas rotas."
        />
    @endif
</div>
