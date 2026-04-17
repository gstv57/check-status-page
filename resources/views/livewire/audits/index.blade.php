<section class="w-full space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div class="space-y-1">
            <flux:heading size="xl">Auditoria</flux:heading>
            <flux:subheading>Acompanhe alterações sensíveis de catálogo, usuários e configurações.</flux:subheading>
        </div>

        @if ($this->hasActiveFilters)
            <flux:button variant="filled" type="button" wire:click="clearFilters">
                Limpar filtros
            </flux:button>
        @endif
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_180px_minmax(0,1fr)_auto]">
            <flux:select wire:model.live="event" label="Evento">
                <option value="">Todos os eventos</option>

                @foreach ($this->eventOptions as $eventValue => $eventLabel)
                    <option value="{{ $eventValue }}" wire:key="audit-event-{{ $eventValue }}">
                        {{ $eventLabel }}
                    </option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="auditableType" label="Tipo">
                <option value="">Todos os tipos</option>

                @foreach ($this->auditableTypeOptions as $typeValue => $typeLabel)
                    <option value="{{ $typeValue }}" wire:key="audit-type-{{ md5($typeValue) }}">
                        {{ $typeLabel }}
                    </option>
                @endforeach
            </flux:select>

            <flux:input
                wire:model.live.debounce.350ms="auditableId"
                label="ID do registro"
                placeholder="Ex.: 12"
            />

            <flux:select wire:model.live="userId" label="Usuário">
                <option value="">Todos os usuários</option>

                @foreach ($this->users as $user)
                    <option value="{{ $user->id }}" wire:key="audit-user-{{ $user->id }}">
                        {{ $user->name }}
                    </option>
                @endforeach
            </flux:select>

            <div class="flex items-end">
                <flux:button variant="filled" type="button" wire:click="clearFilters">
                    Limpar
                </flux:button>
            </div>
        </div>
    </div>

    <div class="space-y-4">
        @forelse ($this->audits as $audit)
            @php($changes = $this->changeSummaries($audit, 5))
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
                            <flux:text>
                                + {{ $modifiedCount - count($changes) }} alteração(ões) adicional(is).
                            </flux:text>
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
                    Ajuste os filtros ou execute alguma alteração auditável para começar o histórico.
                </flux:subheading>
            </div>
        @endforelse
    </div>

    @if ($this->audits->hasPages())
        <div>
            {{ $this->audits->links() }}
        </div>
    @endif
</section>
