<?php

namespace App\Livewire\Audits;

use App\Enums\PermissionName;
use App\Models\User;
use App\Support\Audits\AuditPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use OwenIt\Auditing\Models\Audit;

#[Title('Auditoria')]
class Index extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    #[Url(as: 'event')]
    public string $event = '';

    #[Url(as: 'type')]
    public string $auditableType = '';

    #[Url(as: 'record')]
    public string $auditableId = '';

    #[Url(as: 'user')]
    public string $userId = '';

    /**
     * Authorize access to the audits page.
     */
    public function mount(): void
    {
        $this->authorize(PermissionName::AuditsView->value);
        abort_unless($this->currentUser()->isGlobal(), 403);
    }

    /**
     * Reset pagination when a filter changes.
     */
    public function updatedEvent(): void
    {
        $this->resetPage();
    }

    /**
     * Reset pagination when a filter changes.
     */
    public function updatedAuditableType(): void
    {
        $this->resetPage();
    }

    /**
     * Reset pagination when a filter changes.
     */
    public function updatedAuditableId(): void
    {
        $this->resetPage();
    }

    /**
     * Reset pagination when a filter changes.
     */
    public function updatedUserId(): void
    {
        $this->resetPage();
    }

    /**
     * Clear the active filters.
     */
    public function clearFilters(): void
    {
        $this->reset('event', 'auditableType', 'auditableId', 'userId');
        $this->resetPage();
    }

    /**
     * Get the users available in audit records.
     */
    #[Computed]
    public function users(): Collection
    {
        return User::query()
            ->whereIn('id', Audit::query()->whereNotNull('user_id')->select('user_id'))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Get the available audit event options.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function eventOptions(): array
    {
        return AuditPresenter::eventLabels();
    }

    /**
     * Get the available auditable type options.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function auditableTypeOptions(): array
    {
        return AuditPresenter::auditableTypeLabels();
    }

    /**
     * Get the paginated audit entries.
     */
    #[Computed]
    public function audits(): LengthAwarePaginator
    {
        return Audit::query()
            ->with(['user:id,name', 'auditable'])
            ->when($this->event !== '', fn ($query) => $query->where('event', $this->event))
            ->when($this->auditableType !== '', fn ($query) => $query->where('auditable_type', $this->auditableType))
            ->when($this->auditableId !== '', fn ($query) => $query->where('auditable_id', (int) $this->auditableId))
            ->when($this->userId !== '', fn ($query) => $query->where('user_id', (int) $this->userId))
            ->latest('created_at')
            ->paginate(15);
    }

    /**
     * Determine whether any filter is active.
     */
    #[Computed]
    public function hasActiveFilters(): bool
    {
        return $this->event !== ''
            || $this->auditableType !== ''
            || $this->auditableId !== ''
            || $this->userId !== '';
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
     * Resolve the auditable type label for display.
     */
    public function auditableTypeLabel(?string $type): string
    {
        return AuditPresenter::auditableTypeLabel($type);
    }

    /**
     * Resolve the auditable label for display.
     */
    public function auditableLabel(Audit $audit): string
    {
        return AuditPresenter::auditableLabel($audit);
    }

    /**
     * Summarize the modified values for display.
     *
     * @return array<int, array{attribute: string, old: string, new: string}>
     */
    public function changeSummaries(Audit $audit, int $limit = 5): array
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

    public function render(): View
    {
        return view('livewire.audits.index');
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
}
