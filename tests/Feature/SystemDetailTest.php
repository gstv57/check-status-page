<?php

use App\Enums\RoleName;
use App\Livewire\Entities\FormModal as EntityFormModal;
use App\Livewire\Monitors\FormModal as MonitorFormModal;
use App\Livewire\SystemRoutes\FormModal as SystemRouteFormModal;
use App\Livewire\SystemRoutes\ImportModal as SystemRouteImportModal;
use App\Livewire\Systems\Show as SystemShow;
use App\Models\Entity;
use App\Models\Monitor;
use App\Models\MonitorRun;
use App\Models\System;
use App\Models\SystemRoute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('catalog managers can access the system detail page', function () {
    $user = userWithRole(RoleName::CatalogManager);
    $system = System::factory()->create(['name' => 'Portal Executivo']);

    $this->actingAs($user)
        ->get(route('systems.show', $system))
        ->assertOk()
        ->assertSeeLivewire(SystemShow::class)
        ->assertSee('Portal Executivo')
        ->assertSee('Rotas')
        ->assertSee('Entidades');
});

test('system detail page scopes related records to the selected system', function () {
    $user = userWithRole(RoleName::ClientAdmin);

    $system = System::factory()->create(['name' => 'Portal Executivo']);
    $otherSystem = System::factory()->create(['name' => 'Portal Transparência']);

    $route = SystemRoute::factory()->for($system)->create(['name' => 'home.index']);
    $otherRoute = SystemRoute::factory()->for($otherSystem)->create(['name' => 'transparencia.index']);

    $entity = Entity::factory()->for($system)->create(['name' => 'Prefeitura de Sorocaba']);
    $otherEntity = Entity::factory()->for($otherSystem)->create(['name' => 'Prefeitura de Itu']);

    $monitor = Monitor::factory()->for($entity)->create(['name' => 'Produção Sorocaba']);
    $otherMonitor = Monitor::factory()->for($otherEntity)->create(['name' => 'Produção Itu']);

    $run = MonitorRun::factory()->for($monitor)->create();
    MonitorRun::factory()->for($otherMonitor)->create();

    $component = Livewire::actingAs($user)->test(SystemShow::class, ['system' => $system]);

    $component->set('tab', 'routes');

    expect($component->instance()->routes->modelKeys())->toBe([$route->id]);

    $component->set('tab', 'entities');

    expect($component->instance()->entities->modelKeys())->toBe([$entity->id]);

    $component->set('tab', 'monitors');

    expect($component->instance()->monitors->modelKeys())->toBe([$monitor->id]);

    $component->set('tab', 'runs');

    expect($component->instance()->runs->modelKeys())->toBe([$run->id]);
});

test('system detail page dispatches contextual modal events', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create();

    Livewire::test(SystemShow::class, ['system' => $system])
        ->call('openCreateRouteModal')
        ->assertDispatchedTo(SystemRouteFormModal::class, 'system-routes.form-modal.open', systemId: $system->id)
        ->call('openImportRoutesModal')
        ->assertDispatchedTo(SystemRouteImportModal::class, 'system-routes.import-modal.open', systemId: $system->id)
        ->call('openCreateEntityModal')
        ->assertDispatchedTo(EntityFormModal::class, 'entities.form-modal.open', systemId: $system->id)
        ->call('openCreateMonitorModal')
        ->assertDispatchedTo(MonitorFormModal::class, 'monitors.form-modal.open', systemId: $system->id);
});

test('entity and monitor modals can lock the current system context', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create(['name' => 'Portal Executivo']);
    $entity = Entity::factory()->for($system)->create(['name' => 'Prefeitura de Sorocaba']);

    Livewire::test(EntityFormModal::class)
        ->dispatch('entities.form-modal.open', systemId: $system->id)
        ->assertSet('systemId', (string) $system->id)
        ->assertSee($system->name);

    Livewire::test(MonitorFormModal::class)
        ->dispatch('monitors.form-modal.open', systemId: $system->id)
        ->assertSet('entityId', (string) $entity->id)
        ->assertSee($entity->name)
        ->assertSee($system->name);
});

test('system detail audit tab scopes audit entries to the selected system context', function () {
    $user = userWithRole(RoleName::ClientAdmin);

    $system = System::factory()->create(['name' => 'Portal Executivo']);
    $otherSystem = System::factory()->create(['name' => 'Portal Transparência']);

    $entity = Entity::factory()->for($system)->create(['name' => 'Prefeitura de Sorocaba']);
    $otherEntity = Entity::factory()->for($otherSystem)->create(['name' => 'Prefeitura de Itu']);

    $monitor = Monitor::factory()->for($entity)->create(['name' => 'Produção Sorocaba']);
    $otherMonitor = Monitor::factory()->for($otherEntity)->create(['name' => 'Produção Itu']);

    $component = Livewire::actingAs($user)
        ->test(SystemShow::class, ['system' => $system])
        ->set('tab', 'audits');

    $audits = $component->instance()->audits;

    expect($audits->contains(fn ($audit) => $audit->auditable_type === System::class && $audit->auditable_id === $system->id))->toBeTrue()
        ->and($audits->contains(fn ($audit) => $audit->auditable_type === Entity::class && $audit->auditable_id === $entity->id))->toBeTrue()
        ->and($audits->contains(fn ($audit) => $audit->auditable_type === Monitor::class && $audit->auditable_id === $monitor->id))->toBeTrue()
        ->and($audits->contains(fn ($audit) => $audit->auditable_type === System::class && $audit->auditable_id === $otherSystem->id))->toBeFalse()
        ->and($audits->contains(fn ($audit) => $audit->auditable_type === Entity::class && $audit->auditable_id === $otherEntity->id))->toBeFalse()
        ->and($audits->contains(fn ($audit) => $audit->auditable_type === Monitor::class && $audit->auditable_id === $otherMonitor->id))->toBeFalse();
});

test('system detail route tab paginates, filters, and preserves route filters across scope links', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create(['name' => 'Portal Executivo']);
    $otherSystem = System::factory()->create(['name' => 'Portal Transparência']);

    foreach (range(1, 11) as $index) {
        SystemRoute::factory()->for($system)->create([
            'name' => sprintf('portal.%02d', $index),
            'path' => sprintf('/pagina-%02d', $index),
        ]);
    }

    SystemRoute::factory()->for($otherSystem)->create([
        'name' => 'transparencia.index',
        'path' => '/transparencia',
    ]);

    $component = Livewire::test(SystemShow::class, ['system' => $system])
        ->call('setTab', 'routes')
        ->assertSee('portal.01')
        ->assertDontSee('portal.11')
        ->assertDontSee('transparencia.index')
        ->call('setPage', 2)
        ->assertSee('portal.11')
        ->assertDontSee('portal.01')
        ->set('routeSearch', '11')
        ->assertSee('portal.11')
        ->assertDontSee('portal.10')
        ->assertDontSee('transparencia.index');

    expect($component->instance()->routes->currentPage())->toBe(1)
        ->and($component->instance()->scopeUrl('trashed'))->toBe(route('systems.show', [
            'system' => $system,
            'tab' => 'routes',
            'scope' => 'trashed',
            'routes_q' => '11',
        ]));
});

test('system detail route tab can export and process bulk archive and restore actions', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create(['name' => 'Portal Executivo']);

    $routes = SystemRoute::factory()->count(2)
        ->for($system)
        ->sequence(
            ['name' => 'home.index', 'path' => '/'],
            ['name' => 'transparencia.index', 'path' => '/transparencia'],
        )
        ->create();

    $selectedIds = $routes
        ->sortBy('name')
        ->pluck('id')
        ->map(fn (int $id): string => (string) $id)
        ->values()
        ->all();

    Livewire::test(SystemShow::class, ['system' => $system])
        ->call('setTab', 'routes')
        ->call('exportRoutesJson')
        ->assertFileDownloaded('portal-executivo-routes.json');

    Livewire::test(SystemShow::class, ['system' => $system])
        ->call('setTab', 'routes')
        ->call('selectVisibleRoutes')
        ->assertSet('selectedRouteIds', $selectedIds)
        ->call('archiveSelectedRoutes');

    expect($routes->first()->fresh()->trashed())->toBeTrue()
        ->and($routes->last()->fresh()->trashed())->toBeTrue();

    Livewire::test(SystemShow::class, ['system' => $system])
        ->call('setTab', 'routes')
        ->call('setScope', 'trashed')
        ->call('selectVisibleRoutes')
        ->assertSet('selectedRouteIds', $selectedIds)
        ->call('restoreSelectedRoutes');

    expect($routes->first()->fresh()->trashed())->toBeFalse()
        ->and($routes->last()->fresh()->trashed())->toBeFalse();
});
