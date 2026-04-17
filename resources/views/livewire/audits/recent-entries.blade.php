<div class="space-y-4 rounded-xl border border-zinc-200 bg-zinc-50/60 p-4 dark:border-zinc-700 dark:bg-zinc-800/40">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-1">
            <flux:heading size="sm">Histórico recente</flux:heading>
            <flux:subheading>Últimas alterações auditadas para este registro.</flux:subheading>
        </div>

        <flux:button variant="ghost" :href="$this->auditIndexUrl" wire:navigate>
            Ver histórico completo
        </flux:button>
    </div>

    <div class="space-y-3">
        @forelse ($this->audits as $audit)
            @php($changes = $this->changeSummaries($audit, 3))
            @php($modifiedCount = $this->modifiedCount($audit))

            <div class="rounded-lg border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div class="space-y-2">
                        <div class="flex flex-wrap gap-2">
                            <flux:badge :color="$this->eventColor($audit->event)">
                                {{ $this->eventLabel($audit->event) }}
                            </flux:badge>

                            <flux:text>{{ $audit->user?->name ?? 'Sistema' }}</flux:text>
                        </div>
                    </div>

                    <flux:text>{{ $audit->created_at?->format('d/m/Y H:i:s') }}</flux:text>
                </div>

                <div class="mt-3 space-y-2">
                    @if ($changes !== [])
                        @foreach ($changes as $change)
                            <div class="rounded-md bg-zinc-50 p-2 text-sm dark:bg-zinc-800">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $change['attribute'] }}</div>
                                <div class="text-zinc-600 dark:text-zinc-300">Antes: {{ $change['old'] }}</div>
                                <div class="text-zinc-600 dark:text-zinc-300">Depois: {{ $change['new'] }}</div>
                            </div>
                        @endforeach

                        @if ($modifiedCount > count($changes))
                            <flux:text>+ {{ $modifiedCount - count($changes) }} alteração(ões) adicional(is).</flux:text>
                        @endif
                    @else
                        <flux:text>Evento registrado sem diff detalhado de atributos.</flux:text>
                    @endif
                </div>
            </div>
        @empty
            <flux:text>Nenhuma alteração auditada ainda para este registro.</flux:text>
        @endforelse
    </div>
</div>
