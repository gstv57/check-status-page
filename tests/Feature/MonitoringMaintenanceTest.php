<?php

use App\Enums\MonitorRunStatus;
use App\Models\MonitorResult;
use App\Models\MonitorRun;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('prune monitor history command removes only finalized runs older than the retention window', function () {
    $oldCompletedRun = MonitorRun::factory()->create([
        'status' => MonitorRunStatus::Completed,
        'started_at' => now()->subDays(120),
        'finished_at' => now()->subDays(120)->addMinute(),
    ]);

    $oldFailedRun = MonitorRun::factory()->create([
        'status' => MonitorRunStatus::Failed,
        'started_at' => now()->subDays(100),
        'finished_at' => now()->subDays(100)->addMinute(),
    ]);

    $recentCompletedRun = MonitorRun::factory()->create([
        'status' => MonitorRunStatus::Completed,
        'started_at' => now()->subDays(10),
        'finished_at' => now()->subDays(10)->addMinute(),
    ]);

    $runningRun = MonitorRun::factory()->create([
        'status' => MonitorRunStatus::Running,
        'started_at' => now()->subDays(200),
        'finished_at' => null,
    ]);

    MonitorResult::factory()->for($oldCompletedRun, 'run')->count(2)->create(['system_route_id' => null]);
    MonitorResult::factory()->for($oldFailedRun, 'run')->create(['system_route_id' => null]);
    MonitorResult::factory()->for($recentCompletedRun, 'run')->create(['system_route_id' => null]);
    MonitorResult::factory()->for($runningRun, 'run')->create(['system_route_id' => null]);

    $this->artisan('monitoring:prune-history', ['--days' => 90, '--chunk' => 1])
        ->expectsOutput('2 execução(ões) e 3 resultado(s) removidos.')
        ->assertSuccessful();

    expect(MonitorRun::query()->count())->toBe(2)
        ->and(MonitorResult::query()->count())->toBe(2);

    $this->assertDatabaseMissing('monitor_runs', ['id' => $oldCompletedRun->id]);
    $this->assertDatabaseMissing('monitor_runs', ['id' => $oldFailedRun->id]);
    $this->assertDatabaseHas('monitor_runs', ['id' => $recentCompletedRun->id]);
    $this->assertDatabaseHas('monitor_runs', ['id' => $runningRun->id]);
});

test('prune monitor history command can be disabled by configuration', function () {
    config()->set('monitoring.history_retention_days', 0);

    MonitorRun::factory()->create([
        'status' => MonitorRunStatus::Completed,
        'started_at' => now()->subDays(120),
        'finished_at' => now()->subDays(120)->addMinute(),
    ]);

    $this->artisan('monitoring:prune-history')
        ->expectsOutput('A retenção do histórico está desativada.')
        ->assertSuccessful();

    expect(MonitorRun::query()->count())->toBe(1);
});
