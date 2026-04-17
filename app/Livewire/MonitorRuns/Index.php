<?php

namespace App\Livewire\MonitorRuns;

use App\Enums\MonitorRunStatus;
use App\Models\Monitor;
use App\Models\MonitorRun;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Execuções de monitoramento')]
class Index extends Component
{
    use AuthorizesRequests;

    #[Url(as: 'monitor')]
    public string $monitorId = '';

    #[Url(as: 'status')]
    public string $status = '';

    /**
     * Authorize access to the monitor runs page.
     */
    public function mount(): void
    {
        $this->authorize('viewAny', MonitorRun::class);
    }

    /**
     * Clear the active filters.
     */
    public function clearFilters(): void
    {
        $this->monitorId = '';
        $this->status = '';
    }

    /**
     * Get the available monitors.
     */
    #[Computed]
    public function monitors(): Collection
    {
        return Monitor::query()
            ->withTrashed()
            ->accessibleBy($this->currentUser())
            ->orderBy('name')
            ->get(['id', 'name', 'deleted_at']);
    }

    /**
     * Get the available statuses.
     *
     * @return array<int, MonitorRunStatus>
     */
    #[Computed]
    public function statuses(): array
    {
        return MonitorRunStatus::cases();
    }

    /**
     * Get the list of monitor runs.
     */
    #[Computed]
    public function runs(): Collection
    {
        return MonitorRun::query()
            ->accessibleBy($this->currentUser())
            ->with([
                'monitor:id,entity_id,name,deleted_at',
                'monitor.entity:id,system_id,name',
                'monitor.entity.system:id,name',
            ])
            ->when($this->monitorId !== '', fn ($query) => $query->where('monitor_id', (int) $this->monitorId))
            ->when(
                $this->status !== '' && in_array($this->status, array_column(MonitorRunStatus::cases(), 'value'), true),
                fn ($query) => $query->where('status', $this->status),
            )
            ->latest('started_at')
            ->limit(config('monitoring.results_per_page'))
            ->get();
    }

    /**
     * Get the authenticated user.
     */
    protected function currentUser(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    public function render(): View
    {
        return view('livewire.monitor-runs.index');
    }
}
