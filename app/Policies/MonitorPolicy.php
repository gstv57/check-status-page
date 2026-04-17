<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Monitor;
use App\Models\User;

class MonitorPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::MonitorsViewAny->value);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Monitor $monitor): bool
    {
        return $this->viewAny($user) && $user->canAccessMonitor($monitor);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can(PermissionName::MonitorsCreate->value) && $user->hasAnyEntityAccess();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Monitor $monitor): bool
    {
        return $user->can(PermissionName::MonitorsUpdate->value) && $user->canAccessMonitor($monitor);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Monitor $monitor): bool
    {
        return $user->can(PermissionName::MonitorsDelete->value) && $user->canAccessMonitor($monitor);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Monitor $monitor): bool
    {
        return $user->can(PermissionName::MonitorsRestore->value) && $user->canAccessMonitor($monitor);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Monitor $monitor): bool
    {
        return $user->can(PermissionName::MonitorsForceDelete->value) && $user->canAccessMonitor($monitor);
    }

    /**
     * Determine whether the user can manually run the monitor.
     */
    public function run(User $user, Monitor $monitor): bool
    {
        return $user->can(PermissionName::MonitorsRun->value) && $user->canAccessMonitor($monitor);
    }
}
