<?php

use App\Enums\RoleName;
use App\Livewire\Systems\DeleteModal as SystemDeleteModal;
use App\Livewire\Systems\FormModal as SystemFormModal;
use App\Livewire\Systems\Index as SystemsIndex;
use App\Models\Entity;
use App\Models\System;
use App\Models\SystemRoute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('verified users can access the systems page', function () {
    $user = userWithRole(RoleName::CatalogManager);

    $this->actingAs($user)
        ->get(route('systems.index'))
        ->assertOk()
        ->assertSeeLivewire(SystemsIndex::class);
});

test('systems page exposes system detail links', function () {
    $user = userWithRole(RoleName::CatalogManager);
    $system = System::factory()->create(['name' => 'Portal Executivo']);

    $this->actingAs($user)
        ->get(route('systems.index'))
        ->assertOk()
        ->assertSee(route('systems.show', $system), false);
});

test('systems listing dispatches modal events', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create();

    Livewire::test(SystemsIndex::class)
        ->call('openCreateModal')
        ->assertDispatchedTo(SystemFormModal::class, 'systems.form-modal.open')
        ->call('openEditModal', $system->id)
        ->assertDispatchedTo(SystemFormModal::class, 'systems.form-modal.open', systemId: $system->id)
        ->call('openDeleteModal', $system->id)
        ->assertDispatchedTo(SystemDeleteModal::class, 'systems.delete-modal.open', systemId: $system->id);
});

test('systems form modal can create and update systems', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    Livewire::test(SystemFormModal::class)
        ->dispatch('systems.form-modal.open')
        ->set('name', 'Portal Executivo')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('show', false)
        ->assertDispatchedTo(SystemsIndex::class, 'systems.saved');

    $system = System::query()->firstOrFail();

    expect($system->name)->toBe('Portal Executivo');

    Livewire::test(SystemFormModal::class)
        ->dispatch('systems.form-modal.open', systemId: $system->id)
        ->set('name', 'Portal Executivo Atualizado')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('show', false)
        ->assertDispatchedTo(SystemsIndex::class, 'systems.saved');

    expect($system->refresh()->name)->toBe('Portal Executivo Atualizado');
});

test('systems delete modal archives a system and its relations', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create(['name' => 'Portal Executivo']);

    SystemRoute::factory()->for($system)->create();
    Entity::factory()->for($system)->create();

    Livewire::test(SystemDeleteModal::class)
        ->dispatch('systems.delete-modal.open', systemId: $system->id)
        ->assertSet('show', true)
        ->assertSet('recordLabel', 'Portal Executivo')
        ->call('delete')
        ->assertSet('show', false)
        ->assertDispatchedTo(SystemsIndex::class, 'systems.deleted');

    $this->assertSoftDeleted($system);
    $this->assertSoftDeleted(SystemRoute::withTrashed()->firstOrFail());
    $this->assertSoftDeleted(Entity::withTrashed()->firstOrFail());
});

test('systems delete modal can restore an archived system and its relations', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create(['name' => 'Portal Executivo']);
    $route = SystemRoute::factory()->for($system)->create();
    $entity = Entity::factory()->for($system)->create();

    $system->delete();

    Livewire::test(SystemDeleteModal::class)
        ->dispatch('systems.delete-modal.open', systemId: $system->id, operation: 'restore')
        ->call('restore')
        ->assertSet('show', false)
        ->assertDispatchedTo(SystemsIndex::class, 'systems.restored');

    expect($system->fresh()->trashed())->toBeFalse()
        ->and($route->fresh()->trashed())->toBeFalse()
        ->and($entity->fresh()->trashed())->toBeFalse();
});

test('systems delete modal can permanently remove an archived system', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $system = System::factory()->create(['name' => 'Portal Executivo']);
    $route = SystemRoute::factory()->for($system)->create();
    $entity = Entity::factory()->for($system)->create();

    $system->delete();

    Livewire::test(SystemDeleteModal::class)
        ->dispatch('systems.delete-modal.open', systemId: $system->id, operation: 'force-delete')
        ->call('forceDelete')
        ->assertSet('show', false)
        ->assertDispatchedTo(SystemsIndex::class, 'systems.force-deleted');

    expect(System::withTrashed()->whereKey($system->id)->exists())->toBeFalse()
        ->and(SystemRoute::withTrashed()->whereKey($route->id)->exists())->toBeFalse()
        ->and(Entity::withTrashed()->whereKey($entity->id)->exists())->toBeFalse();
});

test('systems index can show archived systems in trash view', function () {
    $this->actingAs(userWithRole(RoleName::CatalogManager));

    $archivedSystem = System::factory()->create(['name' => 'Portal Arquivado']);
    $activeSystem = System::factory()->create(['name' => 'Portal Principal']);

    $archivedSystem->delete();

    Livewire::test(SystemsIndex::class)
        ->set('scope', 'trashed')
        ->assertSee('Portal Arquivado')
        ->assertDontSee('Portal Principal');
});

test('systems index paginates and resets the page when searching', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    foreach (range(1, 11) as $index) {
        System::factory()->create([
            'name' => sprintf('Portal %02d', $index),
        ]);
    }

    $component = Livewire::test(SystemsIndex::class)
        ->assertSee('Portal 01')
        ->assertDontSee('Portal 11')
        ->call('setPage', 2)
        ->assertSee('Portal 11')
        ->assertDontSee('Portal 01')
        ->set('search', 'Portal 11')
        ->assertSee('Portal 11')
        ->assertDontSee('Portal 10');

    expect($component->instance()->systems->currentPage())->toBe(1);
});

test('systems index can archive and restore selected systems in bulk', function () {
    $this->actingAs(userWithRole(RoleName::ClientAdmin));

    $systems = System::factory()->count(2)
        ->sequence(
            ['name' => 'Portal Alpha'],
            ['name' => 'Portal Beta'],
        )
        ->create();

    $selectedIds = $systems
        ->sortBy('name')
        ->pluck('id')
        ->map(fn (int $id): string => (string) $id)
        ->values()
        ->all();

    Livewire::test(SystemsIndex::class)
        ->call('selectVisibleSystems')
        ->assertSet('selectedIds', $selectedIds)
        ->call('archiveSelected');

    expect($systems->first()->fresh()->trashed())->toBeTrue()
        ->and($systems->last()->fresh()->trashed())->toBeTrue();

    Livewire::test(SystemsIndex::class)
        ->call('setScope', 'trashed')
        ->call('selectVisibleSystems')
        ->assertSet('selectedIds', $selectedIds)
        ->call('restoreSelected');

    expect($systems->first()->fresh()->trashed())->toBeFalse()
        ->and($systems->last()->fresh()->trashed())->toBeFalse();
});
