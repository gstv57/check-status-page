<?php

namespace App\Livewire\Audits;

use App\Support\Audits\AuditPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;
use OwenIt\Auditing\Models\Audit;

class RecentEntries extends Component
{
    public string $auditableType;

    public int $auditableId;

    public int $limit = 4;

    /**
     * Get the recent audit entries for the selected record.
     */
    #[Computed]
    public function audits(): Collection
    {
        return Audit::query()
            ->with('user:id,name')
            ->where('auditable_type', $this->auditableType)
            ->where('auditable_id', $this->auditableId)
            ->latest('created_at')
            ->limit($this->limit)
            ->get();
    }

    /**
     * Resolve the event label for display.
     */
    public function eventLabel(string $event): string
    {
        return AuditPresenter::eventLabel($event);
    }

    /**
     * Resolve the event color for display.
     */
    public function eventColor(string $event): string
    {
        return AuditPresenter::eventColor($event);
    }

    /**
     * Summarize the modified values for display.
     *
     * @return array<int, array{attribute: string, old: string, new: string}>
     */
    public function changeSummaries(Audit $audit, int $limit = 3): array
    {
        return AuditPresenter::changeSummaries($audit, $limit);
    }

    /**
     * Resolve how many fields were modified.
     */
    public function modifiedCount(Audit $audit): int
    {
        return AuditPresenter::modifiedCount($audit);
    }

    /**
     * Build the global audit URL for the current record.
     */
    #[Computed]
    public function auditIndexUrl(): string
    {
        return route('audits.index', [
            'type' => $this->auditableType,
            'record' => $this->auditableId,
        ]);
    }

    public function render(): View
    {
        return view('livewire.audits.recent-entries');
    }
}
