<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('roles.view');
    }

    public function create(User $actor): bool
    {
        return $actor->can('roles.manage');
    }

    public function update(User $actor, Role $role): bool
    {
        if ($role->name === 'Super Admin' && ! $actor->hasRole('Super Admin')) {
            return false;
        }

        return $actor->can('roles.manage');
    }
}
