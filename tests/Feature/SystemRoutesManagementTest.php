<?php

use App\Enums\RoleName;
use App\Livewire\SystemRoutes\DeleteModal as SystemRouteDeleteModal;
use App\Livewire\SystemRoutes\FormModal as SystemRouteFormModal;
use App\Livewire\SystemRoutes\ImportModal as SystemRouteImportModal;
use App\Livewire\SystemRoutes\Index as SystemRoutesIndex;
use App\Models\Entity;
use App\Models\Monitor;
use App\Models\System;
use App\Models\SystemRoute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('legacy system routes page redirects to the system detail route tab', function () {
    $user = userWithRole(RoleName::CatalogManager);
    $system = System::factory()->create();

    $this->actingAs($user)
        ->get(route('systems.routes.index', $system))
        ->assertRedirect(route('systems.show', ['system' => $system, 'tab' => 'routes']));
});

test('legacy system routes url redirects to systems page', function () {
    $user = userWithRole(RoleName::CatalogManager);

    $this->actingAs($user)
        ->get('/rotas')
        ->assertRedirect(route('systems.index'));
});

test('system routes listing dispatches modal events', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create();
    $route = SystemRoute::factory()->for($system)->create();

    Livewire::test(SystemRoutesIndex::class, ['system' => $system])
        ->call('openCreateModal')
        ->assertDispatchedTo(SystemRouteFormModal::class, 'system-routes.form-modal.open', systemId: $system->id)
        ->call('openImportModal')
        ->assertDispatchedTo(SystemRouteImportModal::class, 'system-routes.import-modal.open', systemId: $system->id)
        ->call('openEditModal', $route->id)
        ->assertDispatchedTo(SystemRouteFormModal::class, 'system-routes.form-modal.open', routeId: $route->id, systemId: $system->id)
        ->call('openDeleteModal', $route->id)
        ->assertDispatchedTo(SystemRouteDeleteModal::class, 'system-routes.delete-modal.open', routeId: $route->id);
});

test('system routes form modal can create and update routes', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create(['name' => 'Portal Executivo']);

    Livewire::test(SystemRouteFormModal::class)
        ->dispatch('system-routes.form-modal.open', systemId: $system->id)
        ->set('name', 'home.index')
        ->set('path', '/')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('show', false)
        ->assertDispatchedTo(SystemRoutesIndex::class, 'system-routes.saved');

    $route = SystemRoute::query()->firstOrFail();

    expect($route->system_id)->toBe($system->id)
        ->and($route->name)->toBe('home.index')
        ->and($route->path)->toBe('/');

    Livewire::test(SystemRouteFormModal::class)
        ->dispatch('system-routes.form-modal.open', routeId: $route->id, systemId: $system->id)
        ->set('name', 'transparencia.index')
        ->set('path', '/transparencia')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('show', false)
        ->assertDispatchedTo(SystemRoutesIndex::class, 'system-routes.saved');

    expect($route->refresh()->name)->toBe('transparencia.index')
        ->and($route->path)->toBe('/transparencia');
});

test('system routes delete modal archives routes', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $route = SystemRoute::factory()->create([
        'name' => 'home.index',
        'path' => '/',
    ]);

    Livewire::test(SystemRouteDeleteModal::class)
        ->dispatch('system-routes.delete-modal.open', routeId: $route->id)
        ->assertSet('show', true)
        ->assertSet('recordLabel', 'home.index')
        ->call('delete')
        ->assertSet('show', false)
        ->assertDispatchedTo(SystemRoutesIndex::class, 'system-routes.deleted');

    $this->assertSoftDeleted($route);
});

test('system routes delete modal can restore archived routes', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $route = SystemRoute::factory()->create([
        'name' => 'home.index',
        'path' => '/',
    ]);

    $route->delete();

    Livewire::test(SystemRouteDeleteModal::class)
        ->dispatch('system-routes.delete-modal.open', routeId: $route->id, operation: 'restore')
        ->call('restore')
        ->assertSet('show', false)
        ->assertDispatchedTo(SystemRoutesIndex::class, 'system-routes.restored');

    expect($route->fresh()->trashed())->toBeFalse();
});

test('system routes delete modal can permanently remove archived routes', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $route = SystemRoute::factory()->create([
        'name' => 'home.index',
        'path' => '/',
    ]);

    $route->delete();

    Livewire::test(SystemRouteDeleteModal::class)
        ->dispatch('system-routes.delete-modal.open', routeId: $route->id, operation: 'force-delete')
        ->call('forceDelete')
        ->assertSet('show', false)
        ->assertDispatchedTo(SystemRoutesIndex::class, 'system-routes.force-deleted');

    expect(SystemRoute::withTrashed()->whereKey($route->id)->exists())->toBeFalse();
});

test('system routes in use by monitors cannot be removed', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create();
    $entity = Entity::factory()->for($system)->create();
    $route = SystemRoute::factory()->for($system)->create();
    $monitor = Monitor::factory()->for($entity)->create();

    $monitor->selectedRoutes()->attach($route);

    Livewire::test(SystemRouteDeleteModal::class)
        ->dispatch('system-routes.delete-modal.open', routeId: $route->id)
        ->assertSet('show', true)
        ->assertSet('monitorsCount', 1)
        ->call('delete')
        ->assertSet('show', true);

    expect(SystemRoute::query()->whereKey($route->id)->exists())->toBeTrue();
});

test('system routes index can show archived routes in trash view', function () {
    $this->actingAs(userWithRole(RoleName::CatalogManager));

    $system = System::factory()->create();
    $archivedRoute = SystemRoute::factory()->for($system)->create(['name' => 'home.archived']);
    $activeRoute = SystemRoute::factory()->for($system)->create(['name' => 'home.active']);

    $archivedRoute->delete();

    Livewire::test(SystemRoutesIndex::class, ['system' => $system])
        ->set('scope', 'trashed')
        ->assertSee('home.archived')
        ->assertDontSee('home.active');
});

test('system routes import modal can inspect and save routes from json', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create(['name' => 'Portal Executivo']);

    SystemRoute::factory()->for($system)->create([
        'name' => 'home.index',
        'path' => '/home-antiga',
    ]);

    SystemRoute::factory()->for($system)->create([
        'name' => 'lgpd.index',
        'path' => '/lgpd',
    ]);

    $file = UploadedFile::fake()->createWithContent('rotas.json', json_encode([
        ['name' => 'home.index', 'path' => '/'],
        ['name' => 'lgpd.index', 'path' => '/lgpd'],
        ['name' => 'transparencia.index', 'path' => '/transparencia'],
    ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));

    Livewire::test(SystemRouteImportModal::class)
        ->dispatch('system-routes.import-modal.open', systemId: $system->id)
        ->set('manifest', $file)
        ->call('inspect')
        ->assertHasNoErrors()
        ->assertSet('fileName', 'rotas.json')
        ->assertSet('inspectionStatus', 'valid')
        ->assertSet('newRoutesCount', 1)
        ->assertSet('updatedRoutesCount', 1)
        ->assertSet('unchangedRoutesCount', 1)
        ->assertSee('JSON válido')
        ->call('import')
        ->assertSet('show', false)
        ->assertDispatchedTo(SystemRoutesIndex::class, 'system-routes.saved');

    expect(SystemRoute::query()->where('system_id', $system->id)->count())->toBe(3)
        ->and(SystemRoute::query()->where('system_id', $system->id)->where('name', 'home.index')->value('path'))->toBe('/')
        ->and(SystemRoute::query()->where('system_id', $system->id)->where('name', 'lgpd.index')->value('path'))->toBe('/lgpd')
        ->and(SystemRoute::query()->where('system_id', $system->id)->where('name', 'transparencia.index')->value('path'))->toBe('/transparencia');
});

test('system routes import modal restores archived routes on upsert', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create(['name' => 'Portal Executivo']);

    $archivedRoute = SystemRoute::factory()->for($system)->create([
        'name' => 'home.index',
        'path' => '/home-antiga',
    ]);

    $archivedRoute->delete();

    $file = UploadedFile::fake()->createWithContent('rotas.json', json_encode([
        ['name' => 'home.index', 'path' => '/'],
    ], JSON_THROW_ON_ERROR));

    Livewire::test(SystemRouteImportModal::class)
        ->dispatch('system-routes.import-modal.open', systemId: $system->id)
        ->set('manifest', $file)
        ->call('inspect')
        ->call('import')
        ->assertSet('show', false);

    expect($archivedRoute->fresh()->trashed())->toBeFalse()
        ->and($archivedRoute->fresh()->path)->toBe('/');
});

test('system routes import modal rejects invalid json files', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create();

    $file = UploadedFile::fake()->createWithContent('rotas.json', '{"name":"home.index"}');

    Livewire::test(SystemRouteImportModal::class)
        ->dispatch('system-routes.import-modal.open', systemId: $system->id)
        ->set('manifest', $file)
        ->call('inspect')
        ->assertSet('inspectionStatus', 'invalid')
        ->assertSee('JSON inválido')
        ->assertSet('inspectedRoutes', []);
});

test('system routes import modal shows the expected json format example', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create();

    Livewire::test(SystemRouteImportModal::class)
        ->dispatch('system-routes.import-modal.open', systemId: $system->id)
        ->assertSee('Formato esperado')
        ->assertSee('"name": "home.index"', false)
        ->assertSee('"path": "/transparencia"', false);
});
