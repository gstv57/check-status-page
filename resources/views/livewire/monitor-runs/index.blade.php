<section class="w-full space-y-6" wire:poll.10s>
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div class="space-y-1">
            <flux:heading size="xl">Execuções</flux:heading>
            <flux:subheading>Acompanhe as execuções disparadas manualmente ou pelo scheduler.</flux:subheading>
        </div>

        @can('viewAny', \App\Models\Monitor::class)
            <flux:button variant="filled" :href="route('monitors.index')" wire:navigate>
                Voltar para monitores
            </flux:button>
        @endcan
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,220px)_auto]">
            <flux:select wire:model.live="monitorId" label="Filtrar por monitor">
                <option value="">Todos os monitores</option>

                @foreach ($this->monitors as $monitor)
                    <option value="{{ $monitor->id }}" wire:key="monitor-run-filter-{{ $monitor->id }}">
                        {{ $monitor->name }}{{ $monitor->trashed() ? ' (arquivado)' : '' }}
                    </option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="status" label="Status">
                <option value="">Todos os status</option>

                @foreach ($this->statuses as $availableStatus)
                    <option value="{{ $availableStatus->value }}" wire:key="monitor-run-status-{{ $availableStatus->value }}">
                        {{ $availableStatus->label() }}
                    </option>
                @endforeach
            </flux:select>

            <div class="flex items-end">
                <flux:button variant="filled" type="button" wire:click="clearFilters">
                    Limpar filtros
                </flux:button>
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="mb-6 space-y-1">
            <flux:heading>Histórico recente</flux:heading>
            <flux:subheading>As últimas execuções ajudam a identificar falhas por rota e tendências de tempo de resposta.</flux:subheading>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>Monitor</flux:table.column>
                <flux:table.column>Entidade</flux:table.column>
                <flux:table.column>Status</flux:table.column>
                <flux:table.column>Início</flux:table.column>
                <flux:table.column>Fim</flux:table.column>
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
                                <flux:badge :color="$run->status->badgeColor()">
                                    {{ $run->status->label() }}
                                </flux:badge>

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
                            @if ($run->finished_at)
                                <div class="space-y-1">
                                    <flux:text>{{ $run->finished_at->format('d/m/Y H:i:s') }}</flux:text>
                                    <flux:text>{{ $run->finished_at->diffForHumans() }}</flux:text>
                                </div>
                            @else
                                <flux:text>Em andamento</flux:text>
                            @endif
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
                        <flux:table.cell colspan="7">
                            Nenhuma execução encontrada para os filtros selecionados.
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>
</section>
