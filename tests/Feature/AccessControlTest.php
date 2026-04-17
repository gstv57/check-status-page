<?php

use App\Enums\RoleName;
use App\Jobs\StartMonitorRunJob;
use App\Livewire\Entities\Index as EntitiesIndex;
use App\Livewire\MonitorRuns\Index as MonitorRunsIndex;
use App\Livewire\Monitors\Index as MonitorsIndex;
use App\Models\Entity;
use App\Models\Monitor;
use App\Models\MonitorRun;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;

test('operations viewers cannot access the systems page', function () {
    $this->actingAs(userWithRole(RoleName::OperationsViewer))
        ->get(route('systems.index'))
        ->assertForbidden();
});

test('entity-scoped users only see linked entities, monitors and runs', function () {
    $allowedEntity = Entity::factory()->create(['name' => 'Entidade Permitida']);
    $blockedEntity = Entity::factory()->create(['name' => 'Entidade Bloqueada']);

    $allowedMonitor = Monitor::factory()->for($allowedEntity)->create(['name' => 'Monitor Permitido']);
    $blockedMonitor = Monitor::factory()->for($blockedEntity)->create(['name' => 'Monitor Bloqueado']);

    $allowedRun = MonitorRun::factory()->for($allowedMonitor)->create();
    $blockedRun = MonitorRun::factory()->for($blockedMonitor)->create();

    $this->actingAs(userWithRole(RoleName::OperationsViewer, false, [$allowedEntity]));

    Livewire::test(EntitiesIndex::class)
        ->assertSee('Entidade Permitida')
        ->assertDontSee('Entidade Bloqueada');

    Livewire::test(MonitorsIndex::class)
        ->assertSee('Monitor Permitido')
        ->assertDontSee('Monitor Bloqueado');

    Livewire::test(MonitorRunsIndex::class)
        ->assertSee('Monitor Permitido')
        ->assertDontSee('Monitor Bloqueado');

    $this->get(route('monitor-runs.show', ['monitorRun' => $allowedRun]))
        ->assertOk();

    $this->get(route('monitor-runs.show', ['monitorRun' => $blockedRun]))
        ->assertForbidden();
});

test('entity-scoped monitor managers cannot manually run monitors from other entities', function () {
    $allowedEntity = Entity::factory()->create();
    $blockedEntity = Entity::factory()->create();

    $allowedMonitor = Monitor::factory()->for($allowedEntity)->create();
    $blockedMonitor = Monitor::factory()->for($blockedEntity)->create();

    Bus::fake();

    $this->actingAs(userWithRole(RoleName::MonitorManager, false, [$allowedEntity]));

    Livewire::test(MonitorsIndex::class)
        ->call('runNow', $allowedMonitor->id);

    Bus::assertDispatched(StartMonitorRunJob::class, fn (StartMonitorRunJob $job) => $job->monitorId === $allowedMonitor->id);

    Livewire::test(MonitorsIndex::class)
        ->call('runNow', $blockedMonitor->id)
        ->assertForbidden();
});
