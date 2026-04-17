<?php

use App\Livewire\Audits\Index as AuditsIndex;
use App\Livewire\Entities\Index as EntitiesIndex;
use App\Livewire\MonitorRuns\Index as MonitorRunsIndex;
use App\Livewire\MonitorRuns\Show as MonitorRunsShow;
use App\Livewire\Monitors\Index as MonitorsIndex;
use App\Livewire\Systems\Index as SystemsIndex;
use App\Livewire\Systems\Show as SystemsShow;
use App\Models\Entity;
use App\Models\Monitor;
use App\Models\MonitorRun;
use App\Models\System;
use App\Enums\PermissionName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')
        ->middleware('can:'.PermissionName::DashboardView->value)
        ->name('dashboard');

    Route::livewire('auditoria', AuditsIndex::class)
        ->middleware('can:'.PermissionName::AuditsView->value)
        ->name('audits.index');

    Route::livewire('sistemas', SystemsIndex::class)
        ->middleware('can:viewAny,'.System::class)
        ->name('systems.index');

    Route::livewire('sistemas/{system}', SystemsShow::class)
        ->middleware('can:view,system')
        ->name('systems.show');

    Route::get('sistemas/{system}/rotas', fn (System $system): RedirectResponse => redirect()->route('systems.show', [
        'system' => $system,
        'tab' => 'routes',
    ]))
        ->middleware('can:view,system')
        ->name('systems.routes.index');

    Route::get('rotas', fn (): RedirectResponse => redirect()->route('systems.index'))
        ->middleware('can:viewAny,'.System::class);

    Route::livewire('entidades', EntitiesIndex::class)
        ->middleware('can:viewAny,'.Entity::class)
        ->name('entities.index');

    Route::livewire('monitoramentos', MonitorsIndex::class)
        ->middleware('can:viewAny,'.Monitor::class)
        ->name('monitors.index');

    Route::livewire('monitoramentos/execucoes', MonitorRunsIndex::class)
        ->middleware('can:viewAny,'.MonitorRun::class)
        ->name('monitor-runs.index');

    Route::livewire('monitoramentos/execucoes/{monitorRun}', MonitorRunsShow::class)
        ->middleware('can:view,monitorRun')
        ->name('monitor-runs.show');
});

require __DIR__.'/settings.php';
