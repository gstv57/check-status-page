<?php

namespace App\Livewire\MonitorRuns;

use App\Models\MonitorResult;
use App\Models\MonitorRun;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Detalhes da execução')]
class Show extends Component
{
    use AuthorizesRequests;

    public int $runId;

    public ?string $screenshotPath = null;

    public ?string $screenshotRoute = null;

    /**
     * Bootstrap the component from the route model binding.
     */
    public function mount(MonitorRun $monitorRun): void
    {
        $this->authorize('view', $monitorRun);

        $this->runId = $monitorRun->id;
    }

    /**
     * Open the screenshot modal for the given result.
     */
    public function viewScreenshot(int $resultId): void
    {
        $result = MonitorResult::query()
            ->where('monitor_run_id', $this->runId)
            ->select(['screenshot_path', 'route_name'])
            ->find($resultId);

        if (! $result?->screenshot_path) {
            return;
        }

        $this->screenshotPath = $result->screenshot_path;
        $this->screenshotRoute = $result->route_name;

        $this->dispatch('open-screenshot-modal');
    }

    /**
     * Get the selected monitor run.
     */
    #[Computed]
    public function run(): MonitorRun
    {
        return MonitorRun::query()
            ->accessibleBy($this->currentUser())
            ->with([
                'monitor:id,entity_id,name,mode,schedule_type,deleted_at',
                'monitor.entity:id,system_id,name,url',
                'monitor.entity.system:id,name',
            ])
            ->findOrFail($this->runId);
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

    /**
     * Get the route results associated with the run.
     */
    #[Computed]
    public function results(): Collection
    {
        return MonitorResult::query()
            ->where('monitor_run_id', $this->runId)
            ->orderByDesc('is_success')
            ->orderBy('route_name')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.monitor-runs.show');
    }
}
