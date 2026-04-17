<?php

use App\Enums\RoleName;
use App\Enums\MonitorMode;
use App\Enums\MonitorRouteScope;
use App\Enums\MonitorScheduleType;
use App\Jobs\StartMonitorRunJob;
use App\Livewire\Monitors\DeleteModal as MonitorDeleteModal;
use App\Livewire\Monitors\FormModal as MonitorFormModal;
use App\Livewire\Monitors\Index as MonitorsIndex;
use App\Models\Entity;
use App\Models\Monitor;
use App\Models\MonitorResult;
use App\Models\MonitorRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('verified users can access the monitors page', function () {
    $user = userWithRole(RoleName::OperationsViewer);

    $this->actingAs($user)
        ->get(route('monitors.index'))
        ->assertOk()
        ->assertSeeLivewire(MonitorsIndex::class);
});

test('monitors listing dispatches modal events and manual runs', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $monitor = Monitor::factory()->create();

    Bus::fake();

    Livewire::test(MonitorsIndex::class)
        ->call('openCreateModal')
        ->assertDispatchedTo(MonitorFormModal::class, 'monitors.form-modal.open')
        ->call('openEditModal', $monitor->id)
        ->assertDispatchedTo(MonitorFormModal::class, 'monitors.form-modal.open', monitorId: $monitor->id)
        ->call('openDeleteModal', $monitor->id)
        ->assertDispatchedTo(MonitorDeleteModal::class, 'monitors.delete-modal.open', monitorId: $monitor->id)
        ->call('runNow', $monitor->id);

    Bus::assertDispatched(StartMonitorRunJob::class, fn (StartMonitorRunJob $job) => $job->monitorId === $monitor->id);
});

test('monitors form modal can create and update monitors', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $entity = Entity::factory()->create([
        'name' => 'Prefeitura de Sorocaba',
        'url' => 'https://www.sorocaba.sp.gov.br',
    ]);

    Livewire::test(MonitorFormModal::class)
        ->dispatch('monitors.form-modal.open')
        ->set('entityId', (string) $entity->id)
        ->set('name', 'Produção - Sorocaba')
        ->set('mode', MonitorMode::Local->value)
        ->set('localBaseUrl', 'http://host.docker.internal:8000/')
        ->set('scheduleType', MonitorScheduleType::Recurring->value)
        ->set('routeScope', MonitorRouteScope::All->value)
        ->set('intervalMinutes', '30')
        ->set('timeoutSeconds', '20')
        ->set('expectedStatusFrom', '200')
        ->set('expectedStatusTo', '399')
        ->set('isActive', true)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('show', false)
        ->assertDispatchedTo(MonitorsIndex::class, 'monitors.saved');

    $monitor = Monitor::query()->firstOrFail();

    expect($monitor->entity_id)->toBe($entity->id)
        ->and($monitor->name)->toBe('Produção - Sorocaba')
        ->and($monitor->mode)->toBe(MonitorMode::Local)
        ->and($monitor->route_scope)->toBe(MonitorRouteScope::All)
        ->and($monitor->local_base_url)->toBe('http://host.docker.internal:8000')
        ->and($monitor->schedule_type)->toBe(MonitorScheduleType::Recurring)
        ->and($monitor->interval_minutes)->toBe(30)
        ->and($monitor->timeout_seconds)->toBe(20)
        ->and($monitor->next_run_at)->not->toBeNull();

    Livewire::test(MonitorFormModal::class)
        ->dispatch('monitors.form-modal.open', monitorId: $monitor->id)
        ->set('name', 'Produção Oficial - Sorocaba')
        ->set('mode', MonitorMode::Production->value)
        ->set('localBaseUrl', '')
        ->set('scheduleType', MonitorScheduleType::Manual->value)
        ->set('routeScope', MonitorRouteScope::All->value)
        ->set('timeoutSeconds', '10')
        ->set('expectedStatusFrom', '200')
        ->set('expectedStatusTo', '299')
        ->set('isActive', false)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('show', false)
        ->assertDispatchedTo(MonitorsIndex::class, 'monitors.saved');

    expect($monitor->refresh()->name)->toBe('Produção Oficial - Sorocaba')
        ->and($monitor->mode)->toBe(MonitorMode::Production)
        ->and($monitor->route_scope)->toBe(MonitorRouteScope::All)
        ->and($monitor->local_base_url)->toBeNull()
        ->and($monitor->schedule_type)->toBe(MonitorScheduleType::Manual)
        ->and($monitor->interval_minutes)->toBeNull()
        ->and($monitor->timeout_seconds)->toBe(10)
        ->and($monitor->expected_status_to)->toBe(299)
        ->and($monitor->is_active)->toBeFalse()
        ->and($monitor->next_run_at)->toBeNull();
});

test('monitors form modal can require and persist an explicit subset of routes', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = \App\Models\System::factory()->create(['name' => 'Portal Executivo']);
    $entity = Entity::factory()->for($system)->create(['name' => 'Prefeitura de Sorocaba']);
    $route = \App\Models\SystemRoute::factory()->for($system)->create([
        'name' => 'transparencia.index',
        'path' => '/transparencia',
    ]);

    Livewire::test(MonitorFormModal::class)
        ->dispatch('monitors.form-modal.open')
        ->set('entityId', (string) $entity->id)
        ->set('name', 'Monitor seletivo')
        ->set('mode', MonitorMode::Production->value)
        ->set('scheduleType', MonitorScheduleType::Manual->value)
        ->set('routeScope', MonitorRouteScope::Selected->value)
        ->set('timeoutSeconds', '15')
        ->set('expectedStatusFrom', '200')
        ->set('expectedStatusTo', '399')
        ->call('save')
        ->assertHasErrors(['selectedRouteIds' => ['required']]);

    Livewire::test(MonitorFormModal::class)
        ->dispatch('monitors.form-modal.open')
        ->set('entityId', (string) $entity->id)
        ->set('name', 'Monitor seletivo')
        ->set('mode', MonitorMode::Production->value)
        ->set('scheduleType', MonitorScheduleType::Manual->value)
        ->set('routeScope', MonitorRouteScope::Selected->value)
        ->set('selectedRouteIds', [(string) $route->id])
        ->set('timeoutSeconds', '15')
        ->set('expectedStatusFrom', '200')
        ->set('expectedStatusTo', '399')
        ->call('save')
        ->assertHasNoErrors();

    $monitor = Monitor::query()->where('name', 'Monitor seletivo')->firstOrFail();

    expect($monitor->route_scope)->toBe(MonitorRouteScope::Selected)
        ->and($monitor->selectedRoutes()->pluck('system_routes.id')->all())->toBe([$route->id]);
});

test('monitors delete modal archives monitors and preserves their history', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $monitor = Monitor::factory()->create(['name' => 'Produção - Sorocaba']);
    $run = MonitorRun::factory()->for($monitor)->create();
    MonitorResult::factory()->for($run, 'run')->create();

    Livewire::test(MonitorDeleteModal::class)
        ->dispatch('monitors.delete-modal.open', monitorId: $monitor->id)
        ->assertSet('show', true)
        ->assertSet('recordLabel', 'Produção - Sorocaba')
        ->call('delete')
        ->assertSet('show', false)
        ->assertDispatchedTo(MonitorsIndex::class, 'monitors.deleted');

    $this->assertSoftDeleted($monitor);
    expect(MonitorRun::query()->count())->toBe(1)
        ->and(MonitorResult::query()->count())->toBe(1);
});

test('monitors delete modal can restore archived monitors', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $monitor = Monitor::factory()->create(['name' => 'Produção - Sorocaba']);

    $monitor->delete();

    Livewire::test(MonitorDeleteModal::class)
        ->dispatch('monitors.delete-modal.open', monitorId: $monitor->id, operation: 'restore')
        ->call('restore')
        ->assertSet('show', false)
        ->assertDispatchedTo(MonitorsIndex::class, 'monitors.restored');

    expect($monitor->fresh()->trashed())->toBeFalse();
});

test('monitors delete modal can permanently remove archived monitors and their history', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $monitor = Monitor::factory()->create(['name' => 'Produção - Sorocaba']);
    $run = MonitorRun::factory()->for($monitor)->create();
    $result = MonitorResult::factory()->for($run, 'run')->create();

    $monitor->delete();

    Livewire::test(MonitorDeleteModal::class)
        ->dispatch('monitors.delete-modal.open', monitorId: $monitor->id, operation: 'force-delete')
        ->call('forceDelete')
        ->assertSet('show', false)
        ->assertDispatchedTo(MonitorsIndex::class, 'monitors.force-deleted');

    expect(Monitor::withTrashed()->whereKey($monitor->id)->exists())->toBeFalse()
        ->and(MonitorRun::query()->whereKey($run->id)->exists())->toBeFalse()
        ->and(MonitorResult::query()->whereKey($result->id)->exists())->toBeFalse();
});

test('monitors index can show archived monitors in trash view', function () {
    $this->actingAs(userWithRole(RoleName::OperationsViewer));

    $archivedMonitor = Monitor::factory()->create(['name' => 'Monitor Arquivado']);
    $activeMonitor = Monitor::factory()->create(['name' => 'Monitor Principal']);

    $archivedMonitor->delete();

    Livewire::test(MonitorsIndex::class)
        ->set('scope', 'trashed')
        ->assertSee('Monitor Arquivado')
        ->assertDontSee('Monitor Principal');
});

test('monitors index can filter by system and entity, paginate, and reset the page when searching', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = \App\Models\System::factory()->create(['name' => 'Portal Executivo']);
    $entity = Entity::factory()->for($system)->create(['name' => 'Prefeitura de Sorocaba']);

    $otherSystem = \App\Models\System::factory()->create(['name' => 'Portal Transparência']);
    $otherEntity = Entity::factory()->for($otherSystem)->create(['name' => 'Prefeitura de Itu']);

    foreach (range(1, 11) as $index) {
        Monitor::factory()->for($entity)->create([
            'name' => sprintf('Monitor %02d', $index),
        ]);
    }

    Monitor::factory()->for($otherEntity)->create([
        'name' => 'Monitor Externo',
    ]);

    $component = Livewire::test(MonitorsIndex::class)
        ->set('entityId', (string) $otherEntity->id)
        ->set('systemId', (string) $system->id)
        ->assertSet('entityId', '')
        ->set('entityId', (string) $entity->id)
        ->assertSee('Monitor 01')
        ->assertDontSee('Monitor 11')
        ->assertDontSee('Monitor Externo')
        ->call('setPage', 2)
        ->assertSee('Monitor 11')
        ->assertDontSee('Monitor 01')
        ->set('search', 'Monitor 11')
        ->assertSee('Monitor 11')
        ->assertDontSee('Monitor 10')
        ->assertDontSee('Monitor Externo');

    expect($component->instance()->monitors->currentPage())->toBe(1);
});

test('monitors index can archive and restore selected monitors in bulk', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $entity = Entity::factory()->create(['name' => 'Prefeitura de Sorocaba']);

    $monitors = Monitor::factory()->count(2)
        ->for($entity)
        ->sequence(
            ['name' => 'Monitor Alpha'],
            ['name' => 'Monitor Beta'],
        )
        ->create();

    $selectedIds = $monitors
        ->sortBy('name')
        ->pluck('id')
        ->map(fn (int $id): string => (string) $id)
        ->values()
        ->all();

    Livewire::test(MonitorsIndex::class)
        ->set('entityId', (string) $entity->id)
        ->call('selectVisibleMonitors')
        ->assertSet('selectedIds', $selectedIds)
        ->call('archiveSelected');

    expect($monitors->first()->fresh()->trashed())->toBeTrue()
        ->and($monitors->last()->fresh()->trashed())->toBeTrue();

    Livewire::test(MonitorsIndex::class)
        ->set('entityId', (string) $entity->id)
        ->call('setScope', 'trashed')
        ->call('selectVisibleMonitors')
        ->assertSet('selectedIds', $selectedIds)
        ->call('restoreSelected');

    expect($monitors->first()->fresh()->trashed())->toBeFalse()
        ->and($monitors->last()->fresh()->trashed())->toBeFalse();
});
