<?php

namespace App\Policies;

use App\Models\Guardian;
use App\Models\User;

class GuardianPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('guardians.view');
    }

    public function view(User $actor, Guardian $guardian): bool
    {
        return $actor->can('guardians.view') || $guardian->user_id === $actor->id;
    }

    public function manage(User $actor): bool
    {
        return $actor->can('guardians.manage');
    }
}
