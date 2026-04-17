<?php

namespace App\Livewire\Monitors;

use App\Actions\Audits\RecordCustomAuditAction;
use App\Enums\MonitorMode;
use App\Enums\MonitorRouteScope;
use App\Enums\MonitorScheduleType;
use App\Livewire\Support\BaseFormModal;
use App\Models\Entity;
use App\Models\Monitor;
use App\Models\System;
use App\Models\SystemRoute;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;

class FormModal extends BaseFormModal
{
    public string $contextSystemId = '';

    public string $entityId = '';

    /** @var array<int, string> */
    public array $selectedRouteIds = [];

    public bool $isActive = true;

    public string $intervalMinutes = '';

    public string $localBaseUrl = '';

    public string $mode = '';

    public string $name = '';

    public string $scheduleType = '';

    public string $routeScope = '';

    public string $timeoutSeconds = '';

    public string $requestDelayMs = '0';

    public string $expectedStatusFrom = '';

    public string $expectedStatusTo = '';

    protected RecordCustomAuditAction $recordCustomAudit;

    /**
     * Bootstrap the modal dependencies.
     */
    public function boot(RecordCustomAuditAction $recordCustomAudit): void
    {
        $this->recordCustomAudit = $recordCustomAudit;
    }

    /**
     * Open the modal for creating or editing a monitor.
     */
    #[On('monitors.form-modal.open')]
    public function open(?int $monitorId = null, ?int $systemId = null): void
    {
        $this->contextSystemId = $systemId ? (string) $systemId : '';

        if ($monitorId) {
            $this->authorize('update', Monitor::query()->findOrFail($monitorId));
        } else {
            $this->authorize('create', Monitor::class);
        }

        $this->openFormModal($monitorId);
    }

    /**
     * Persist the current monitor data.
     */
    public function save(): void
    {
        $this->name = trim($this->name);
        $this->localBaseUrl = $this->normalizeUrl($this->localBaseUrl);

        $validated = $this->validate();

        $isRecurring = $validated['scheduleType'] === MonitorScheduleType::Recurring->value;
        $isActive = (bool) $validated['isActive'];
        $entity = $this->selectedEntity();

        if (! $entity || ! $this->currentUser()->hasEntityAccess($entity)) {
            abort(403);
        }

        $payload = [
            'entity_id' => (int) $validated['entityId'],
            'name' => $validated['name'],
            'mode' => $validated['mode'],
            'local_base_url' => $validated['mode'] === MonitorMode::Local->value
                ? $validated['localBaseUrl']
                : null,
            'schedule_type' => $validated['scheduleType'],
            'route_scope' => $validated['routeScope'],
            'interval_minutes' => $isRecurring
                ? (int) $validated['intervalMinutes']
                : null,
            'timeout_seconds' => (int) $validated['timeoutSeconds'],
            'request_delay_ms' => (int) $validated['requestDelayMs'] > 0 ? (int) $validated['requestDelayMs'] : null,
            'expected_status_from' => (int) $validated['expectedStatusFrom'],
            'expected_status_to' => (int) $validated['expectedStatusTo'],
            'is_active' => $isActive,
            'next_run_at' => $isActive && $isRecurring ? now() : null,
        ];

        $routeIds = $validated['routeScope'] === MonitorRouteScope::Selected->value
            ? array_map('intval', $this->selectedRouteIds)
            : [];
        $monitor = null;

        DB::transaction(function () use ($payload, $routeIds, &$monitor): void {
            $previousSelectedRoutes = [];

            if ($this->editingRecordId) {
                $monitor = Monitor::query()
                    ->with('selectedRoutes:id,name,path')
                    ->findOrFail($this->editingRecordId);

                $this->authorize('update', $monitor);

                $previousSelectedRoutes = $this->selectedRoutesAuditPayload($monitor);
                $monitor->update($payload);
            } else {
                $this->authorize('create', Monitor::class);

                $monitor = Monitor::query()->create($payload);
            }

            $monitor->selectedRoutes()->sync($routeIds);
            $monitor->load('selectedRoutes:id,name,path');

            $currentSelectedRoutes = $this->selectedRoutesAuditPayload($monitor);

            if ($previousSelectedRoutes !== $currentSelectedRoutes) {
                ($this->recordCustomAudit)(
                    $monitor,
                    'routes_synced',
                    ['selected_routes' => $previousSelectedRoutes],
                    ['selected_routes' => $currentSelectedRoutes],
                );
            }
        });

        if ($this->editingRecordId) {
            $this->dispatchSuccess('monitors.saved', Index::class, 'Monitor atualizado com sucesso.');

            return;
        }

        $this->dispatchSuccess('monitors.saved', Index::class, 'Monitor cadastrado com sucesso.');
    }

    /**
     * Get the modal heading.
     */
    #[Computed]
    public function modalHeading(): string
    {
        return $this->editingRecordId
            ? 'Editar monitor'
            : 'Novo monitor';
    }

    /**
     * Get the modal description.
     */
    #[Computed]
    public function modalSubheading(): string
    {
        return $this->hasLockedSystem()
            ? 'Configure monitores para as entidades vinculadas a este sistema.'
            : 'Configure a entidade, o cenário de teste e a periodicidade da verificação.';
    }

    /**
     * Get the submit button label.
     */
    #[Computed]
    public function submitLabel(): string
    {
        return $this->editingRecordId
            ? 'Salvar alterações'
            : 'Cadastrar monitor';
    }

    /**
     * Reset route selection when entity changes.
     */
    public function updatedEntityId(): void
    {
        $this->selectedRouteIds = [];
    }

    /**
     * Reset explicit selections when the route scope changes.
     */
    public function updatedRouteScope(): void
    {
        if ($this->routeScope === MonitorRouteScope::All->value) {
            $this->selectedRouteIds = [];
        }
    }

    /**
     * Get the available entities.
     */
    #[Computed]
    public function entities(): Collection
    {
        return Entity::query()
            ->accessibleBy($this->currentUser())
            ->when(
                $this->contextSystemId !== '',
                fn ($query) => $query->where('system_id', (int) $this->contextSystemId),
            )
            ->with('system:id,name')
            ->orderBy('name')
            ->get(['id', 'system_id', 'name']);
    }

    /**
     * Determine whether the current interaction is locked to a system.
     */
    #[Computed]
    public function hasLockedSystem(): bool
    {
        return $this->contextSystemId !== '';
    }

    /**
     * Get the current system name for contextual copy.
     */
    #[Computed]
    public function currentSystemName(): string
    {
        if ($this->contextSystemId === '') {
            return '';
        }

        return (string) (System::query()->find((int) $this->contextSystemId)?->name ?? '');
    }

    /**
     * Get the routes available for the selected entity's system.
     */
    #[Computed]
    public function availableRoutes(): Collection
    {
        if (! $this->entityId) {
            return collect();
        }

        $entity = $this->entities->firstWhere('id', (int) $this->entityId);

        if (! $entity?->system_id) {
            return collect();
        }

        return SystemRoute::query()
            ->where('system_id', $entity->system_id)
            ->orderBy('name')
            ->get(['id', 'name', 'path']);
    }

    /**
     * Get the interval options.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function intervalOptions(): array
    {
        return config('monitoring.interval_options');
    }

    /**
     * Get the request delay options.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function requestDelayOptions(): array
    {
        return config('monitoring.request_delay_options');
    }

    /**
     * The validation rules for the modal.
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'entityId' => [
                'required',
                'integer',
                Rule::exists((new Entity())->getTable(), 'id')
                    ->where(function ($query) {
                        $query->whereNull('deleted_at');

                        if ($this->contextSystemId !== '') {
                            $query->where('system_id', (int) $this->contextSystemId);
                        }

                        if (! $this->currentUser()->isGlobal()) {
                            $query->whereIn('id', $this->currentUser()->accessibleEntityIds());
                        }
                    }),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(Monitor::class, 'name')
                    ->where(fn ($query) => $query->where('entity_id', (int) $this->entityId))
                    ->ignore($this->editingRecordId),
            ],
            'mode' => ['required', Rule::in(array_column(MonitorMode::cases(), 'value'))],
            'localBaseUrl' => [
                Rule::requiredIf($this->mode === MonitorMode::Local->value),
                'nullable',
                'string',
                'max:2048',
                'url',
            ],
            'scheduleType' => ['required', Rule::in(array_column(MonitorScheduleType::cases(), 'value'))],
            'routeScope' => ['required', Rule::in(array_column(MonitorRouteScope::cases(), 'value'))],
            'intervalMinutes' => [
                Rule::requiredIf($this->scheduleType === MonitorScheduleType::Recurring->value),
                'nullable',
                'integer',
                Rule::in(array_keys(config('monitoring.interval_options'))),
            ],
            'timeoutSeconds' => ['required', 'integer', 'min:1', 'max:120'],
            'requestDelayMs' => ['required', 'integer', Rule::in(array_keys(config('monitoring.request_delay_options')))],
            'expectedStatusFrom' => ['required', 'integer', 'min:100', 'max:599'],
            'expectedStatusTo' => ['required', 'integer', 'min:100', 'max:599', 'gte:expectedStatusFrom'],
            'isActive' => ['boolean'],
            'selectedRouteIds' => [
                'array',
                Rule::requiredIf($this->routeScope === MonitorRouteScope::Selected->value),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (
                        $this->routeScope === MonitorRouteScope::Selected->value
                        && count($value ?? []) === 0
                    ) {
                        $fail('Selecione pelo menos uma rota para o monitor.');
                    }
                },
            ],
            'selectedRouteIds.*' => [
                'integer',
                Rule::exists((new SystemRoute())->getTable(), 'id')
                    ->where(function ($query) {
                        $query->whereNull('deleted_at');

                        if ($this->selectedEntitySystemId() !== null) {
                            $query->where('system_id', $this->selectedEntitySystemId());
                        }
                    }),
            ],
        ];
    }

    /**
     * Resolve the monitor being edited.
     */
    protected function resolveRecord(int $recordId): Model
    {
        return Monitor::query()->with('selectedRoutes:id')->findOrFail($recordId);
    }

    /**
     * Fill the form from the given monitor.
     */
    protected function fillForm(Model $record): void
    {
        /** @var Monitor $record */
        $this->entityId = (string) $record->entity_id;
        $this->name = $record->name;
        $this->mode = $record->mode->value;
        $this->localBaseUrl = $record->local_base_url ?? '';
        $this->scheduleType = $record->schedule_type->value;
        $this->routeScope = $record->route_scope->value;
        $this->intervalMinutes = $record->interval_minutes ? (string) $record->interval_minutes : '';
        $this->timeoutSeconds = (string) $record->timeout_seconds;
        $this->requestDelayMs = (string) ($record->request_delay_ms ?? 0);
        $this->expectedStatusFrom = (string) $record->expected_status_from;
        $this->expectedStatusTo = (string) $record->expected_status_to;
        $this->isActive = $record->is_active;
        $this->selectedRouteIds = $record->selectedRoutes->pluck('id')->map(fn ($id) => (string) $id)->all();
    }

    /**
     * Reset the form fields.
     */
    protected function resetFormFields(): void
    {
        $this->entityId = $this->defaultEntityId();
        $this->selectedRouteIds = [];
        $this->name = '';
        $this->mode = MonitorMode::Production->value;
        $this->localBaseUrl = '';
        $this->scheduleType = MonitorScheduleType::Manual->value;
        $this->routeScope = MonitorRouteScope::All->value;
        $this->intervalMinutes = (string) array_key_first(config('monitoring.interval_options'));
        $this->timeoutSeconds = (string) config('monitoring.default_timeout_seconds');
        $this->requestDelayMs = '0';
        $this->expectedStatusFrom = (string) config('monitoring.default_expected_status_from');
        $this->expectedStatusTo = (string) config('monitoring.default_expected_status_to');
        $this->isActive = true;
    }

    /**
     * Get the default entity selection.
     */
    protected function defaultEntityId(): string
    {
        $entity = $this->entities->first();

        return $entity ? (string) $entity->id : '';
    }

    /**
     * Reset the form modal state.
     */
    protected function resetModalState(): void
    {
        $this->contextSystemId = '';

        parent::resetModalState();
    }

    /**
     * Normalize the URL before persisting it.
     */
    protected function normalizeUrl(string $url): string
    {
        $url = trim($url);

        if ($url === '') {
            return '';
        }

        return rtrim($url, '/');
    }

    /**
     * Build the selected route payload for custom audit entries.
     *
     * @return array<int, array{name: string, path: string}>
     */
    protected function selectedRoutesAuditPayload(Monitor $monitor): array
    {
        return $monitor->selectedRoutes
            ->sortBy('name')
            ->map(fn (SystemRoute $route): array => [
                'name' => $route->name,
                'path' => $route->path,
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve the selected entity from the current form state.
     */
    protected function selectedEntity(): ?Entity
    {
        if ($this->entityId === '') {
            return null;
        }

        return $this->entities->firstWhere('id', (int) $this->entityId);
    }

    /**
     * Resolve the system ID for the selected entity.
     */
    protected function selectedEntitySystemId(): ?int
    {
        return $this->selectedEntity()?->system_id;
    }

    /**
     * Get the authenticated user.
     */
    protected function currentUser(): \App\Models\User
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();

        return $user;
    }

    public function render(): View
    {
        return view('livewire.monitors.form-modal');
    }
}
