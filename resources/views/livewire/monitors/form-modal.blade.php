@php use App\Enums\MonitorMode; @endphp
@php use App\Enums\MonitorRouteScope; @endphp
@php use App\Enums\MonitorScheduleType; @endphp

<div>
    <x-crud.modal
        wire:model="show"
        class="max-w-3xl"
        :heading="$this->modalHeading"
        :subheading="$this->modalSubheading"
    >
        @if ($this->entities->isEmpty())
            <div class="space-y-6">
                <flux:callout
                    variant="warning"
                    icon="exclamation-circle"
                    heading="Nenhuma entidade disponível"
                    text="Cadastre uma entidade antes de criar um monitor."
                />

                <div class="flex justify-end">
                    <flux:button variant="filled" type="button" wire:click="cancel">
                        Fechar
                    </flux:button>
                </div>
            </div>
        @else
            <div class="space-y-6">
                <form wire:submit="save" class="space-y-6">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="space-y-2">
                            <flux:select wire:model.live="entityId" label="Entidade" required>
                                @foreach ($this->entities as $entity)
                                    <option value="{{ $entity->id }}" wire:key="monitor-modal-entity-{{ $entity->id }}">
                                        {{ $entity->name }}{{ $this->hasLockedSystem ? '' : ' ('.$entity->system->name.')' }}
                                    </option>
                                @endforeach
                            </flux:select>

                            @if ($this->hasLockedSystem)
                                <flux:text>Listando apenas entidades do sistema {{ $this->currentSystemName }}.</flux:text>
                            @endif
                        </div>

                        <flux:input
                            wire:model="name"
                            label="Nome do monitor"
                            placeholder="Ex.: Produção - Prefeitura de Sorocaba"
                            required
                        />

                        <flux:select wire:model.live="mode" label="Cenário de teste" required>
                            @foreach (MonitorMode::cases() as $monitorMode)
                                <option value="{{ $monitorMode->value }}" wire:key="monitor-mode-{{ $monitorMode->value }}">
                                    {{ $monitorMode->label() }}
                                </option>
                            @endforeach
                        </flux:select>

                        <flux:select wire:model.live="scheduleType" label="Agendamento" required>
                            @foreach (MonitorScheduleType::cases() as $monitorScheduleType)
                                <option value="{{ $monitorScheduleType->value }}" wire:key="monitor-schedule-{{ $monitorScheduleType->value }}">
                                    {{ $monitorScheduleType->label() }}
                                </option>
                            @endforeach
                        </flux:select>

                        <flux:select wire:model.live="routeScope" label="Escopo das rotas" required>
                            @foreach (MonitorRouteScope::cases() as $monitorRouteScope)
                                <option value="{{ $monitorRouteScope->value }}" wire:key="monitor-route-scope-{{ $monitorRouteScope->value }}">
                                    {{ $monitorRouteScope->label() }}
                                </option>
                            @endforeach
                        </flux:select>

                        @if ($mode === MonitorMode::Local->value)
                            <div class="md:col-span-2 space-y-2">
                                <flux:input
                                    wire:model="localBaseUrl"
                                    label="Base local"
                                    placeholder="Ex.: http://host.docker.internal:8000"
                                    required
                                />

                                <flux:text>
                                    Em Docker, prefira `host.docker.internal` no lugar de `127.0.0.1`.
                                </flux:text>
                            </div>
                        @endif

                        @if ($scheduleType === MonitorScheduleType::Recurring->value)
                            <flux:select wire:model="intervalMinutes" label="Intervalo" required>
                                @foreach ($this->intervalOptions as $minutes => $label)
                                    <option value="{{ $minutes }}" wire:key="monitor-interval-{{ $minutes }}">
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </flux:select>
                        @endif

                        <flux:input
                            wire:model="timeoutSeconds"
                            type="number"
                            min="1"
                            max="120"
                            label="Timeout (segundos)"
                            required
                        />

                        <flux:select wire:model="requestDelayMs" label="Intervalo entre requisições">
                            @foreach ($this->requestDelayOptions as $ms => $label)
                                <option value="{{ $ms }}" wire:key="delay-{{ $ms }}">{{ $label }}</option>
                            @endforeach
                        </flux:select>

                        <flux:input
                            wire:model="expectedStatusFrom"
                            type="number"
                            min="100"
                            max="599"
                            label="Status esperado de"
                            required
                        />

                        <flux:input
                            wire:model="expectedStatusTo"
                            type="number"
                            min="100"
                            max="599"
                            label="Status esperado até"
                            required
                        />

                        <div class="md:col-span-2">
                            <flux:checkbox wire:model="isActive" label="Monitor ativo" />
                        </div>
                    </div>

                    @if ($routeScope === MonitorRouteScope::Selected->value && $this->availableRoutes->isNotEmpty())
                        <div class="space-y-3">
                            <div class="space-y-1">
                                <flux:heading size="sm">Rotas monitoradas</flux:heading>
                                <flux:subheading>
                                    Selecione explicitamente as rotas que serão verificadas neste monitor.
                                </flux:subheading>
                            </div>

                            <div class="max-h-48 space-y-2 overflow-y-auto rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                                @foreach ($this->availableRoutes as $route)
                                    <flux:checkbox
                                        wire:key="route-{{ $route->id }}"
                                        wire:model="selectedRouteIds"
                                        value="{{ $route->id }}"
                                        :label="$route->name"
                                        :description="$route->path"
                                    />
                                @endforeach
                            </div>

                            @if (count($selectedRouteIds) > 0)
                                <flux:text>
                                    {{ count($selectedRouteIds) }} de {{ $this->availableRoutes->count() }} rota(s) selecionada(s).
                                </flux:text>
                            @endif
                        </div>
                    @elseif ($routeScope === MonitorRouteScope::All->value && $this->availableRoutes->isNotEmpty())
                        <flux:callout
                            variant="info"
                            icon="information-circle"
                            heading="Todas as rotas ativas do sistema"
                            text="Este monitor executará automaticamente as {{ $this->availableRoutes->count() }} rotas disponíveis para a entidade selecionada."
                        />
                    @endif

                    <div class="flex justify-end gap-2">
                        <flux:button variant="filled" type="button" wire:click="cancel">
                            Cancelar
                        </flux:button>

                        <flux:button variant="primary" type="submit">
                            {{ $this->submitLabel }}
                        </flux:button>
                    </div>
                </form>

                @if ($editingRecordId && auth()->user()->can(\App\Enums\PermissionName::AuditsView->value))
                    <livewire:audits.recent-entries
                        :auditable-type="\App\Models\Monitor::class"
                        :auditable-id="$editingRecordId"
                        :wire:key="'monitor-audits-'.$editingRecordId"
                    />
                @endif
            </div>
        @endif
    </x-crud.modal>
</div>
