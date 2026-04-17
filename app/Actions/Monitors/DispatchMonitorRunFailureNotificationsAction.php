<?php

namespace App\Actions\Monitors;

use App\Enums\MonitorRunStatus;
use App\Enums\PermissionName;
use App\Models\MonitorRun;
use App\Models\User;
use App\Notifications\MonitorRunAlertNotification;
use Illuminate\Support\Facades\Notification;

class DispatchMonitorRunFailureNotificationsAction
{
    /**
     * Dispatch failure alerts for partial or failed runs.
     */
    public function __invoke(MonitorRun $run): void
    {
        $run->loadMissing('monitor.entity.system');

        if (! in_array($run->status, [MonitorRunStatus::Partial, MonitorRunStatus::Failed], true)) {
            return;
        }

        $recipients = User::query()
            ->with('entities:id')
            ->orderBy('id')
            ->get()
            ->filter(function (User $user) use ($run): bool {
                return $user->can(PermissionName::DashboardView->value)
                    && $user->can(PermissionName::MonitorRunsViewAny->value)
                    && $user->canAccessMonitor($run->monitor);
            })
            ->values();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new MonitorRunAlertNotification($run));
    }
}
