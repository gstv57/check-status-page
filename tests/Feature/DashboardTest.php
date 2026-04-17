<?php

use App\Enums\RoleName;
use App\Enums\MonitorRunStatus;
use App\Livewire\Dashboard as DashboardComponent;
use App\Models\Entity;
use App\Models\Monitor;
use App\Models\MonitorResult;
use App\Models\MonitorRun;
use App\Models\System;
use App\Models\User;
use App\Notifications\MonitorRunAlertNotification;
use Livewire\Livewire;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authorized users can visit the dashboard', function () {
    $user = userWithRole(RoleName::OperationsViewer);
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('users without dashboard permission cannot visit the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertForbidden();
});

test('dashboard can filter metrics by system and entity and show unstable routes', function () {
    $user = userWithRole(RoleName::OperationsViewer);

    $system = System::factory()->create(['name' => 'Portal Executivo']);
    $entity = Entity::factory()->for($system)->create(['name' => 'Prefeitura de Sorocaba']);

    $otherSystem = System::factory()->create(['name' => 'Portal Transparência']);
    $otherEntity = Entity::factory()->for($otherSystem)->create(['name' => 'Prefeitura de Itu']);

    $monitor = Monitor::factory()->for($entity)->create(['name' => 'Monitor Sorocaba', 'is_active' => true]);
    $otherMonitor = Monitor::factory()->for($otherEntity)->create(['name' => 'Monitor Itu', 'is_active' => true]);

    $run = MonitorRun::factory()->for($monitor)->create([
        'status' => MonitorRunStatus::Partial,
        'success_count' => 1,
        'failure_count' => 2,
        'total_routes' => 3,
        'average_response_time_ms' => 1400,
        'started_at' => now()->subDay(),
        'finished_at' => now()->subDay()->addMinute(),
    ]);

    MonitorResult::factory()->count(3)->for($run, 'run')->sequence(
        ['route_name' => 'transparencia.index', 'path' => '/transparencia', 'is_success' => false, 'status_code' => 500, 'response_time_ms' => 1800, 'started_at' => now()->subDay()],
        ['route_name' => 'transparencia.index', 'path' => '/transparencia', 'is_success' => false, 'status_code' => 500, 'response_time_ms' => 2000, 'started_at' => now()->subDay()],
        ['route_name' => 'transparencia.index', 'path' => '/transparencia', 'is_success' => true, 'status_code' => 200, 'response_time_ms' => 1600, 'started_at' => now()->subDay()],
    )->create();

    $otherRun = MonitorRun::factory()->for($otherMonitor)->create([
        'status' => MonitorRunStatus::Completed,
        'success_count' => 2,
        'failure_count' => 0,
        'total_routes' => 2,
        'average_response_time_ms' => 300,
        'started_at' => now()->subDay(),
        'finished_at' => now()->subDay()->addMinute(),
    ]);

    MonitorResult::factory()->count(2)->for($otherRun, 'run')->sequence(
        ['route_name' => 'home.index', 'path' => '/', 'is_success' => true, 'status_code' => 200, 'response_time_ms' => 250, 'started_at' => now()->subDay()],
        ['route_name' => 'home.index', 'path' => '/', 'is_success' => true, 'status_code' => 200, 'response_time_ms' => 350, 'started_at' => now()->subDay()],
    )->create();

    Livewire::actingAs($user)
        ->test(DashboardComponent::class)
        ->set('systemId', (string) $system->id)
        ->set('entityId', (string) $entity->id)
        ->assertSee('Monitor Sorocaba')
        ->assertDontSee('Monitor Itu')
        ->assertSee('Rotas mais instáveis')
        ->assertSee('transparencia.index')
        ->assertDontSee('home.index');
});

test('dashboard shows and can mark monitor alerts as read', function () {
    $user = userWithRole(RoleName::OperationsViewer);

    $system = System::factory()->create(['name' => 'Portal Executivo']);
    $entity = Entity::factory()->for($system)->create(['name' => 'Prefeitura de Sorocaba']);
    $monitor = Monitor::factory()->for($entity)->create(['name' => 'Monitor Crítico']);
    $run = MonitorRun::factory()->for($monitor)->create([
        'status' => MonitorRunStatus::Failed,
        'success_count' => 0,
        'failure_count' => 2,
        'total_routes' => 2,
        'started_at' => now()->subMinutes(5),
        'finished_at' => now()->subMinutes(4),
    ]);

    $user->notify(new MonitorRunAlertNotification($run->fresh('monitor.entity.system')));

    $component = Livewire::actingAs($user)
        ->test(DashboardComponent::class)
        ->assertSee('Alertas recentes')
        ->assertSee('Monitor Crítico')
        ->assertSee('Prefeitura de Sorocaba');

    $notificationId = $user->notifications()->firstOrFail()->id;

    $component->call('markAlertAsRead', $notificationId);

    expect($user->fresh()->unreadNotifications()->count())->toBe(0);
});
