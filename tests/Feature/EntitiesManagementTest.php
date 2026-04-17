<?php

use App\Enums\RoleName;
use App\Livewire\Entities\DeleteModal as EntityDeleteModal;
use App\Livewire\Entities\FormModal as EntityFormModal;
use App\Livewire\Entities\Index as EntitiesIndex;
use App\Models\Entity;
use App\Models\Monitor;
use App\Models\System;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('verified users can access the entities page', function () {
    $user = userWithRole(RoleName::OperationsViewer);

    $this->actingAs($user)
        ->get(route('entities.index'))
        ->assertOk()
        ->assertSeeLivewire(EntitiesIndex::class);
});

test('entities listing dispatches modal events', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $entity = Entity::factory()->create();

    Livewire::test(EntitiesIndex::class)
        ->call('openCreateModal')
        ->assertDispatchedTo(EntityFormModal::class, 'entities.form-modal.open')
        ->call('openEditModal', $entity->id)
        ->assertDispatchedTo(EntityFormModal::class, 'entities.form-modal.open', entityId: $entity->id)
        ->call('openDeleteModal', $entity->id)
        ->assertDispatchedTo(EntityDeleteModal::class, 'entities.delete-modal.open', entityId: $entity->id);
});

test('entities form modal can create and update entities', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create(['name' => 'Portal Executivo']);

    Livewire::test(EntityFormModal::class)
        ->dispatch('entities.form-modal.open')
        ->set('systemId', (string) $system->id)
        ->set('name', 'Prefeitura de Sorocaba')
        ->set('url', 'https://www.sorocaba.sp.gov.br/')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('show', false)
        ->assertDispatchedTo(EntitiesIndex::class, 'entities.saved');

    $entity = Entity::query()->firstOrFail();

    expect($entity->system_id)->toBe($system->id)
        ->and($entity->name)->toBe('Prefeitura de Sorocaba')
        ->and($entity->url)->toBe('https://www.sorocaba.sp.gov.br');

    Livewire::test(EntityFormModal::class)
        ->dispatch('entities.form-modal.open', entityId: $entity->id)
        ->set('name', 'Prefeitura Municipal de Sorocaba')
        ->set('url', 'https://portal.sorocaba.sp.gov.br')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('show', false)
        ->assertDispatchedTo(EntitiesIndex::class, 'entities.saved');

    expect($entity->refresh()->name)->toBe('Prefeitura Municipal de Sorocaba')
        ->and($entity->url)->toBe('https://portal.sorocaba.sp.gov.br');
});

test('entities delete modal archives entities and their monitors', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $entity = Entity::factory()->create([
        'name' => 'Prefeitura de Sorocaba',
        'url' => 'https://www.sorocaba.sp.gov.br',
    ]);
    $monitor = Monitor::factory()->for($entity)->create();

    Livewire::test(EntityDeleteModal::class)
        ->dispatch('entities.delete-modal.open', entityId: $entity->id)
        ->assertSet('show', true)
        ->assertSet('recordLabel', 'Prefeitura de Sorocaba')
        ->call('delete')
        ->assertSet('show', false)
        ->assertDispatchedTo(EntitiesIndex::class, 'entities.deleted');

    $this->assertSoftDeleted($entity);
    $this->assertSoftDeleted($monitor);
});

test('entities delete modal can restore archived entities and monitors', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $entity = Entity::factory()->create([
        'name' => 'Prefeitura de Sorocaba',
        'url' => 'https://www.sorocaba.sp.gov.br',
    ]);
    $monitor = Monitor::factory()->for($entity)->create();

    $entity->delete();

    Livewire::test(EntityDeleteModal::class)
        ->dispatch('entities.delete-modal.open', entityId: $entity->id, operation: 'restore')
        ->call('restore')
        ->assertSet('show', false)
        ->assertDispatchedTo(EntitiesIndex::class, 'entities.restored');

    expect($entity->fresh()->trashed())->toBeFalse()
        ->and($monitor->fresh()->trashed())->toBeFalse();
});

test('entities delete modal can permanently remove archived entities', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $entity = Entity::factory()->create([
        'name' => 'Prefeitura de Sorocaba',
        'url' => 'https://www.sorocaba.sp.gov.br',
    ]);
    $monitor = Monitor::factory()->for($entity)->create();

    $entity->delete();

    Livewire::test(EntityDeleteModal::class)
        ->dispatch('entities.delete-modal.open', entityId: $entity->id, operation: 'force-delete')
        ->call('forceDelete')
        ->assertSet('show', false)
        ->assertDispatchedTo(EntitiesIndex::class, 'entities.force-deleted');

    expect(Entity::withTrashed()->whereKey($entity->id)->exists())->toBeFalse()
        ->and(Monitor::withTrashed()->whereKey($monitor->id)->exists())->toBeFalse();
});

test('entities index can show archived entities in trash view', function () {
    $this->actingAs(userWithRole(RoleName::OperationsViewer));

    $archivedEntity = Entity::factory()->create(['name' => 'Entidade Arquivada']);
    $activeEntity = Entity::factory()->create(['name' => 'Entidade Principal']);

    $archivedEntity->delete();

    Livewire::test(EntitiesIndex::class)
        ->set('scope', 'trashed')
        ->assertSee('Entidade Arquivada')
        ->assertDontSee('Entidade Principal');
});

test('entities index can filter by system, paginate, and reset the page when searching', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create(['name' => 'Portal Executivo']);
    $otherSystem = System::factory()->create(['name' => 'Portal Transparência']);

    foreach (range(1, 11) as $index) {
        Entity::factory()->for($system)->create([
            'name' => sprintf('Entidade %02d', $index),
            'url' => sprintf('https://entidade-%02d.test', $index),
        ]);
    }

    Entity::factory()->for($otherSystem)->create([
        'name' => 'Entidade Externa',
        'url' => 'https://externa.test',
    ]);

    $component = Livewire::test(EntitiesIndex::class)
        ->set('systemId', (string) $system->id)
        ->assertSee('Entidade 01')
        ->assertDontSee('Entidade 11')
        ->assertDontSee('Entidade Externa')
        ->call('setPage', 2)
        ->assertSee('Entidade 11')
        ->assertDontSee('Entidade 01')
        ->set('search', 'Entidade 11')
        ->assertSee('Entidade 11')
        ->assertDontSee('Entidade 10')
        ->assertDontSee('Entidade Externa');

    expect($component->instance()->entities->currentPage())->toBe(1);
});

test('entities index can archive and restore selected entities in bulk', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create(['name' => 'Portal Executivo']);

    $entities = Entity::factory()->count(2)
        ->for($system)
        ->sequence(
            ['name' => 'Entidade Alpha', 'url' => 'https://alpha.test'],
            ['name' => 'Entidade Beta', 'url' => 'https://beta.test'],
        )
        ->create();

    $selectedIds = $entities
        ->sortBy('name')
        ->pluck('id')
        ->map(fn (int $id): string => (string) $id)
        ->values()
        ->all();

    Livewire::test(EntitiesIndex::class)
        ->set('systemId', (string) $system->id)
        ->call('selectVisibleEntities')
        ->assertSet('selectedIds', $selectedIds)
        ->call('archiveSelected');

    expect($entities->first()->fresh()->trashed())->toBeTrue()
        ->and($entities->last()->fresh()->trashed())->toBeTrue();

    Livewire::test(EntitiesIndex::class)
        ->set('systemId', (string) $system->id)
        ->call('setScope', 'trashed')
        ->call('selectVisibleEntities')
        ->assertSet('selectedIds', $selectedIds)
        ->call('restoreSelected');

    expect($entities->first()->fresh()->trashed())->toBeFalse()
        ->and($entities->last()->fresh()->trashed())->toBeFalse();
});
