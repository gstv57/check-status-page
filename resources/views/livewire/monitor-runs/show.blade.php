@php use App\Enums\MonitorRunStatus; @endphp

<section class="w-full space-y-6" @if ($this->run->status === MonitorRunStatus::Running) wire:poll.5s @endif>
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div class="space-y-1">
            <flux:heading size="xl">Detalhes da execução</flux:heading>
            <flux:subheading>Inspecione o retorno de cada rota testada nesta execução.</flux:subheading>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button
                variant="filled"
                :href="route('monitor-runs.index', ['monitor' => $this->run->monitor_id])"
                wire:navigate
            >
                Voltar para execuções
            </flux:button>

            @can('viewAny', \App\Models\Monitor::class)
                <flux:button variant="filled" :href="route('monitors.index')" wire:navigate>
                    Monitores
                </flux:button>
            @endcan
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text>Monitor</flux:text>
            <flux:heading>{{ $this->run->monitor->name }}</flux:heading>
            <flux:text>{{ $this->run->monitor->entity->name }}</flux:text>

            @if ($this->run->monitor->trashed())
                <div class="mt-2">
                    <flux:badge color="amber">Monitor arquivado</flux:badge>
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text>Status</flux:text>
            <div class="mt-2">
                <flux:badge :color="$this->run->status->badgeColor()">
                    {{ $this->run->status->label() }}
                </flux:badge>
            </div>
            <flux:text class="mt-2">{{ $this->run->success_count }}/{{ $this->run->total_routes }} rota(s) OK</flux:text>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text>Base usada</flux:text>
            <flux:heading size="base">{{ $this->run->base_url }}</flux:heading>
            <flux:text>{{ $this->run->monitor->mode->label() }}</flux:text>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text>Tempo médio</flux:text>
            <flux:heading>
                {{ $this->run->average_response_time_ms ? $this->run->average_response_time_ms.' ms' : '-' }}
            </flux:heading>
            <flux:text>{{ $this->run->started_at->format('d/m/Y H:i:s') }}</flux:text>
        </div>
    </div>

    @if ($this->run->error_message)
        <flux:callout
            variant="danger"
            icon="x-circle"
            heading="A execução terminou com um erro geral"
            :text="$this->run->error_message"
        />
    @endif

    <div class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="mb-6 space-y-1">
            <flux:heading>Resultados por rota</flux:heading>
            <flux:subheading>Confira o código HTTP, o tempo de resposta e o erro retornado por cada verificação.</flux:subheading>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>Rota</flux:table.column>
                <flux:table.column>URL testada</flux:table.column>
                <flux:table.column>Status</flux:table.column>
                <flux:table.column>Tempo</flux:table.column>
                <flux:table.column>Detalhes</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->results as $result)
                    <flux:table.row :key="$result->id">
                        <flux:table.cell>
                            <div class="space-y-1">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $result->route_name }}</div>
                                <flux:text>{{ $result->path }}</flux:text>
                            </div>
                        </flux:table.cell>

                        <flux:table.cell>
                            <div class="space-y-1">
                                <a
                                    href="{{ $result->full_url }}"
                                    target="_blank"
                                    rel="noreferrer"
                                    class="text-zinc-600 underline decoration-zinc-300 underline-offset-4 hover:text-zinc-900 dark:text-zinc-300 dark:decoration-zinc-600 dark:hover:text-white"
                                >
                                    {{ $result->full_url }}
                                </a>

                                @if ($result->final_url && $result->final_url !== $result->full_url)
                                    <flux:text>Destino final: {{ $result->final_url }}</flux:text>
                                @endif
                            </div>
                        </flux:table.cell>

                        <flux:table.cell>
                            <flux:badge :color="$result->is_success ? 'emerald' : 'rose'">
                                {{ $result->status_code ? 'HTTP '.$result->status_code : 'Falha' }}
                            </flux:badge>
                        </flux:table.cell>

                        <flux:table.cell>
                            {{ $result->response_time_ms ? $result->response_time_ms.' ms' : '-' }}
                        </flux:table.cell>

                        <flux:table.cell>
                            <div class="space-y-2">
                                @if ($result->error_message)
                                    <div class="space-y-1">
                                        <flux:text>{{ $result->error_type }}</flux:text>
                                        <flux:text>{{ $result->error_message }}</flux:text>
                                    </div>
                                @else
                                    <flux:text>Resposta dentro da faixa esperada.</flux:text>
                                @endif

                                @if ($result->screenshot_path)
                                    <flux:button
                                        size="sm"
                                        icon="camera"
                                        wire:click="viewScreenshot({{ $result->id }})"
                                    >
                                        Ver screenshot
                                    </flux:button>
                                @elseif (! $result->is_success)
                                    <flux:text class="text-xs italic text-zinc-400">Screenshot pendente…</flux:text>
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5">
                            Nenhum resultado registrado ainda para esta execução.
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    @script
    <script>
        $wire.on('open-screenshot-modal', () => {
            Flux.modal('screenshot-modal').show();
        });
    </script>
    @endscript

    <flux:modal name="screenshot-modal" class="w-full max-w-5xl">
        <div class="space-y-4">
            <div class="space-y-1">
                <flux:heading>Screenshot do erro</flux:heading>
                @if ($screenshotRoute)
                    <flux:subheading>{{ $screenshotRoute }}</flux:subheading>
                @endif
            </div>

            @if ($screenshotPath)
                <img
                    src="{{ asset('storage/'.$screenshotPath) }}"
                    alt="Screenshot da rota com erro"
                    class="w-full rounded-lg border border-zinc-200 dark:border-zinc-700"
                >
            @endif
        </div>
    </flux:modal>
</section>
