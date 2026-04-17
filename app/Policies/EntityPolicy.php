<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Entity;
use App\Models\User;

class EntityPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::EntitiesViewAny->value);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Entity $entity): bool
    {
        return $this->viewAny($user) && $user->hasEntityAccess($entity);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isGlobal() && $user->can(PermissionName::EntitiesCreate->value);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Entity $entity): bool
    {
        return $user->can(PermissionName::EntitiesUpdate->value) && $user->hasEntityAccess($entity);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Entity $entity): bool
    {
        return $user->can(PermissionName::EntitiesDelete->value) && $user->hasEntityAccess($entity);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Entity $entity): bool
    {
        return $user->can(PermissionName::EntitiesRestore->value) && $user->hasEntityAccess($entity);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Entity $entity): bool
    {
        return $user->can(PermissionName::EntitiesForceDelete->value) && $user->hasEntityAccess($entity);
    }
}
