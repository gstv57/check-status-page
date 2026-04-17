<?php

use App\Enums\RoleName;
use App\Actions\Monitors\FinalizeMonitorRunAction;
use App\Actions\Monitors\StartMonitorRunAction;
use App\Enums\MonitorMode;
use App\Enums\MonitorRouteScope;
use App\Enums\MonitorRunStatus;
use App\Enums\MonitorScheduleType;
use App\Jobs\CheckMonitorRouteJob;
use App\Jobs\StartMonitorRunJob;
use App\Livewire\MonitorRuns\Index as MonitorRunsIndex;
use App\Livewire\MonitorRuns\Show as MonitorRunsShow;
use App\Models\Entity;
use App\Models\Monitor;
use App\Models\MonitorResult;
use App\Models\MonitorRun;
use App\Models\System;
use App\Models\SystemRoute;
use App\Notifications\MonitorRunAlertNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('verified users can access the monitor runs pages', function () {
    $user = userWithRole(RoleName::OperationsViewer);
    $run = MonitorRun::factory()->create();

    $this->actingAs($user)
        ->get(route('monitor-runs.index'))
        ->assertOk()
        ->assertSeeLivewire(MonitorRunsIndex::class);

    $this->actingAs($user)
        ->get(route('monitor-runs.show', ['monitorRun' => $run->id]))
        ->assertOk()
        ->assertSeeLivewire(MonitorRunsShow::class);
});

test('dispatch due monitors command enqueues only eligible recurring monitors', function () {
    $dueMonitor = Monitor::factory()->recurring(5)->create([
        'is_active' => true,
        'next_run_at' => now()->subMinute(),
    ]);

    $runningMonitor = Monitor::factory()->recurring(5)->create([
        'is_active' => true,
        'next_run_at' => now()->subMinute(),
    ]);

    MonitorRun::factory()->for($runningMonitor)->create([
        'status' => MonitorRunStatus::Running,
    ]);

    Monitor::factory()->create([
        'schedule_type' => MonitorScheduleType::Manual,
        'next_run_at' => null,
    ]);

    Bus::fake();

    $this->artisan('monitors:dispatch-due')
        ->expectsOutput('1 monitor(es) enfileirado(s).')
        ->assertSuccessful();

    Bus::assertDispatched(StartMonitorRunJob::class, fn (StartMonitorRunJob $job) => $job->monitorId === $dueMonitor->id);
    Bus::assertNotDispatched(StartMonitorRunJob::class, fn (StartMonitorRunJob $job) => $job->monitorId === $runningMonitor->id);
});

test('start monitor run action creates a run and batches one job per route', function () {
    $system = System::factory()->create();
    $entity = Entity::factory()->for($system)->create();

    SystemRoute::factory()->for($system)->create(['name' => 'home.index', 'path' => '/']);
    SystemRoute::factory()->for($system)->create(['name' => 'transparencia.index', 'path' => '/transparencia']);

    $monitor = Monitor::factory()->for($entity)->create([
        'mode' => MonitorMode::Production,
        'schedule_type' => MonitorScheduleType::Recurring,
        'route_scope' => MonitorRouteScope::All,
        'interval_minutes' => 15,
        'is_active' => true,
        'next_run_at' => now()->subMinute(),
    ]);

    Bus::fake();

    $run = app(StartMonitorRunAction::class)($monitor);

    expect($run->status)->toBe(MonitorRunStatus::Running)
        ->and($run->total_routes)->toBe(2)
        ->and($run->batch_id)->not->toBeNull()
        ->and($monitor->fresh()->next_run_at)->not->toBeNull();

    Bus::assertBatched(fn ($batch) => $batch->name === 'monitor-run-'.$run->id && count($batch->jobs) === 2);
});

test('start monitor run action uses only explicitly selected routes when configured', function () {
    $system = System::factory()->create();
    $entity = Entity::factory()->for($system)->create();

    $selectedRoute = SystemRoute::factory()->for($system)->create(['name' => 'home.index', 'path' => '/']);
    SystemRoute::factory()->for($system)->create(['name' => 'transparencia.index', 'path' => '/transparencia']);

    $monitor = Monitor::factory()->for($entity)->create([
        'mode' => MonitorMode::Production,
        'schedule_type' => MonitorScheduleType::Manual,
        'route_scope' => MonitorRouteScope::Selected,
    ]);

    $monitor->selectedRoutes()->sync([$selectedRoute->id]);

    Bus::fake();

    $run = app(StartMonitorRunAction::class)($monitor);

    expect($run->total_routes)->toBe(1);

    Bus::assertBatched(fn ($batch) => $batch->name === 'monitor-run-'.$run->id && count($batch->jobs) === 1);
});

test('check monitor route job stores successful results and finalizes the run summary', function () {
    $system = System::factory()->create();
    $entity = Entity::factory()->for($system)->create(['url' => 'https://www.sorocaba.sp.gov.br']);
    $route = SystemRoute::factory()->for($system)->create(['name' => 'portal.index', 'path' => '/portal']);
    $monitor = Monitor::factory()->for($entity)->create([
        'mode' => MonitorMode::Production,
        'schedule_type' => MonitorScheduleType::Manual,
    ]);

    $run = MonitorRun::factory()->for($monitor)->create([
        'status' => MonitorRunStatus::Running,
        'base_url' => 'https://www.sorocaba.sp.gov.br',
        'total_routes' => 1,
    ]);

    Http::fake([
        'https://www.sorocaba.sp.gov.br/portal' => Http::response('ok', 200),
    ]);

    (new CheckMonitorRouteJob(
        monitorRunId: $run->id,
        systemRouteId: $route->id,
        routeName: $route->name,
        path: $route->path,
        baseUrl: $run->base_url,
        timeoutSeconds: 15,
        expectedStatusFrom: 200,
        expectedStatusTo: 399,
    ))->handle();

    app(FinalizeMonitorRunAction::class)($run->fresh());

    $result = MonitorResult::query()->firstOrFail();
    $run = $run->fresh();

    expect($result->status_code)->toBe(200)
        ->and($result->is_success)->toBeTrue()
        ->and($result->route_name)->toBe('portal.index');

    expect($run->status)->toBe(MonitorRunStatus::Completed)
        ->and($run->success_count)->toBe(1)
        ->and($run->failure_count)->toBe(0)
        ->and($run->finished_at)->not->toBeNull();
});

test('check monitor route job stores connection failures', function () {
    $system = System::factory()->create();
    $entity = Entity::factory()->for($system)->create(['url' => 'https://www.sorocaba.sp.gov.br']);
    $route = SystemRoute::factory()->for($system)->create(['name' => 'portal.index', 'path' => '/portal']);
    $monitor = Monitor::factory()->for($entity)->create();
    $run = MonitorRun::factory()->for($monitor)->create([
        'status' => MonitorRunStatus::Running,
        'base_url' => 'https://www.sorocaba.sp.gov.br',
        'total_routes' => 1,
    ]);

    Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

    (new CheckMonitorRouteJob(
        monitorRunId: $run->id,
        systemRouteId: $route->id,
        routeName: $route->name,
        path: $route->path,
        baseUrl: $run->base_url,
        timeoutSeconds: 15,
        expectedStatusFrom: 200,
        expectedStatusTo: 399,
    ))->handle();

    $result = MonitorResult::query()->firstOrFail();

    expect($result->is_success)->toBeFalse()
        ->and($result->status_code)->toBeNull()
        ->and($result->error_type)->toBe('timeout')
        ->and($result->error_message)->toContain('timed out');
});

test('failed and partial runs notify dashboard users with access to the monitor entity', function () {
    Notification::fake();

    $system = System::factory()->create(['name' => 'Portal Executivo']);
    $entity = Entity::factory()->for($system)->create(['name' => 'Prefeitura de Sorocaba']);
    $otherEntity = Entity::factory()->for($system)->create(['name' => 'Prefeitura de Itu']);

    $monitor = Monitor::factory()->for($entity)->create(['name' => 'Monitor Crítico']);
    $run = MonitorRun::factory()->for($monitor)->create([
        'status' => MonitorRunStatus::Running,
        'total_routes' => 2,
        'started_at' => now()->subMinute(),
    ]);

    MonitorResult::factory()->for($run, 'run')->create(['is_success' => true, 'status_code' => 200]);

    $globalViewer = userWithRole(RoleName::OperationsViewer);
    $scopedViewer = userWithRole(RoleName::OperationsViewer, false, [$entity]);
    $otherViewer = userWithRole(RoleName::OperationsViewer, false, [$otherEntity]);

    app(FinalizeMonitorRunAction::class)($run->fresh());

    Notification::assertSentTo($globalViewer, MonitorRunAlertNotification::class);
    Notification::assertSentTo($scopedViewer, MonitorRunAlertNotification::class);
    Notification::assertNotSentTo($otherViewer, MonitorRunAlertNotification::class);
});

test('archived monitors remain visible in monitor run history', function () {
    $this->actingAs(userWithRole(RoleName::OperationsViewer));

    $monitor = Monitor::factory()->create(['name' => 'Produção - Sorocaba']);
    $run = MonitorRun::factory()->for($monitor)->create();

    $monitor->delete();

    Livewire::test(MonitorRunsIndex::class)
        ->assertSee('Produção - Sorocaba')
        ->assertSee('Arquivado');

    Livewire::test(MonitorRunsShow::class, ['monitorRun' => $run])
        ->assertSee('Produção - Sorocaba')
        ->assertSee('Monitor arquivado');
});
