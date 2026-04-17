<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\SystemRoute;
use App\Models\User;

class SystemRoutePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::SystemRoutesViewAny->value);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, SystemRoute $systemRoute): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isGlobal() && $user->can(PermissionName::SystemRoutesCreate->value);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, SystemRoute $systemRoute): bool
    {
        return $user->isGlobal() && $user->can(PermissionName::SystemRoutesUpdate->value);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, SystemRoute $systemRoute): bool
    {
        return $user->isGlobal() && $user->can(PermissionName::SystemRoutesDelete->value);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, SystemRoute $systemRoute): bool
    {
        return $user->isGlobal() && $user->can(PermissionName::SystemRoutesRestore->value);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, SystemRoute $systemRoute): bool
    {
        return $user->isGlobal() && $user->can(PermissionName::SystemRoutesForceDelete->value);
    }

    /**
     * Determine whether the user can import route manifests.
     */
    public function import(User $user): bool
    {
        return $user->isGlobal() && $user->can(PermissionName::SystemRoutesImport->value);
    }
}
