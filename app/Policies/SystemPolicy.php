<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\System;
use App\Models\User;

class SystemPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::SystemsViewAny->value);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, System $system): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isGlobal() && $user->can(PermissionName::SystemsCreate->value);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, System $system): bool
    {
        return $user->isGlobal() && $user->can(PermissionName::SystemsUpdate->value);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, System $system): bool
    {
        return $user->isGlobal() && $user->can(PermissionName::SystemsDelete->value);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, System $system): bool
    {
        return $user->isGlobal() && $user->can(PermissionName::SystemsRestore->value);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, System $system): bool
    {
        return $user->isGlobal() && $user->can(PermissionName::SystemsForceDelete->value);
    }
}
