<?php

use App\Enums\RoleName;
use App\Livewire\Audits\Index as AuditsIndex;
use App\Livewire\Audits\RecentEntries;
use App\Livewire\Monitors\DeleteModal as MonitorDeleteModal;
use App\Livewire\SystemRoutes\ImportModal as SystemRouteImportModal;
use App\Models\Entity;
use App\Models\Monitor;
use App\Models\System;
use App\Models\SystemRoute;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use OwenIt\Auditing\Models\Audit;

beforeEach(function (): void {
    config(['audit.console' => true]);
});

test('authenticated users can access the audits page and inspect audited changes', function () {
    $user = userWithRole(RoleName::ClientAdmin);
    $user->forceFill(['name' => 'Ana Auditoria'])->save();

    $this->actingAs($user);

    $system = System::query()->create(['name' => 'Portal Executivo']);
    $system->update(['name' => 'Portal Executivo Atualizado']);
    $system->delete();
    $system->restore();
    $system->delete();

    Livewire::test(\App\Livewire\Systems\DeleteModal::class)
        ->dispatch('systems.delete-modal.open', systemId: $system->id, operation: 'force-delete')
        ->call('forceDelete')
        ->assertDispatchedTo(\App\Livewire\Systems\Index::class, 'systems.force-deleted');

    $events = Audit::query()
        ->where('auditable_type', $system->getMorphClass())
        ->where('auditable_id', $system->id)
        ->pluck('event')
        ->all();

    expect($events)->toContain('created', 'updated', 'deleted', 'restored', 'force_deleted');

    $this->get(route('audits.index'))
        ->assertOk()
        ->assertSeeLivewire(AuditsIndex::class)
        ->assertSee('Auditoria')
        ->assertSee('Portal Executivo')
        ->assertSee('Exclusão permanente');
});

test('route import records a custom audit with file metadata and summary', function () {
    $user = userWithRole(RoleName::ClientAdmin);
    $system = System::factory()->create(['name' => 'Portal Executivo']);

    $this->actingAs($user);

    SystemRoute::factory()->for($system)->create([
        'name' => 'home.index',
        'path' => '/home-antiga',
    ]);

    $file = UploadedFile::fake()->createWithContent('rotas.json', json_encode([
        ['name' => 'home.index', 'path' => '/'],
        ['name' => 'transparencia.index', 'path' => '/transparencia'],
    ], JSON_THROW_ON_ERROR));

    Livewire::test(SystemRouteImportModal::class)
        ->dispatch('system-routes.import-modal.open', systemId: $system->id)
        ->set('manifest', $file)
        ->call('inspect')
        ->call('import')
        ->assertDispatchedTo(\App\Livewire\SystemRoutes\Index::class, 'system-routes.saved');

    $audit = Audit::query()
        ->where('auditable_type', $system->getMorphClass())
        ->where('auditable_id', $system->id)
        ->where('event', 'routes_imported')
        ->latest('id')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->new_values['file_name'])->toBe('rotas.json')
        ->and($audit->new_values['routes_in_file'])->toBe(2)
        ->and($audit->new_values['new_routes_count'])->toBe(1)
        ->and($audit->new_values['updated_routes_count'])->toBe(1);
});

test('recent entries component renders the audit trail for a specific record', function () {
    $user = userWithRole(RoleName::ClientAdmin);
    $user->forceFill(['name' => 'Carla Controle'])->save();
    $this->actingAs($user);

    $entity = Entity::factory()->create(['name' => 'Prefeitura de Sorocaba']);
    $entity->update(['name' => 'Prefeitura Municipal de Sorocaba']);

    Livewire::test(RecentEntries::class, [
        'auditableType' => $entity->getMorphClass(),
        'auditableId' => $entity->id,
        'limit' => 5,
    ])
        ->assertSee('Histórico recente')
        ->assertSee('Atualização')
        ->assertSee('Carla Controle')
        ->assertSee('Nome')
        ->assertSee('Prefeitura Municipal de Sorocaba');
});

test('user audits do not expose sensitive authentication fields', function () {
    $actor = userWithRole(RoleName::ClientAdmin);
    $user = User::factory()->create([
        'name' => 'Usuário Original',
        'email' => 'original@example.com',
    ]);

    $this->actingAs($actor);

    $user->update([
        'name' => 'Usuário Atualizado',
        'password' => 'nova-senha-secreta',
    ]);

    $audit = Audit::query()
        ->where('auditable_type', $user->getMorphClass())
        ->where('auditable_id', $user->id)
        ->where('event', 'updated')
        ->latest('id')
        ->firstOrFail();

    expect($audit->new_values)->toHaveKey('name')
        ->and($audit->new_values)->not->toHaveKey('password')
        ->and($audit->new_values)->not->toHaveKey('remember_token')
        ->and($audit->new_values)->not->toHaveKey('two_factor_secret');
});

test('monitor force delete records a custom audit event', function () {
    $user = userWithRole(RoleName::ClientAdmin);
    $monitor = Monitor::factory()->create(['name' => 'Produção - Sorocaba']);

    $this->actingAs($user);

    $monitor->delete();

    Livewire::test(MonitorDeleteModal::class)
        ->dispatch('monitors.delete-modal.open', monitorId: $monitor->id, operation: 'force-delete')
        ->call('forceDelete')
        ->assertDispatchedTo(\App\Livewire\Monitors\Index::class, 'monitors.force-deleted');

    expect(
        Audit::query()
            ->where('auditable_type', $monitor->getMorphClass())
            ->where('auditable_id', $monitor->id)
            ->where('event', 'force_deleted')
            ->exists()
    )->toBeTrue();
});
