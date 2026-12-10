<?php

namespace App\Policies;

use App\Models\SchoolClass;
use App\Models\User;

class SchoolClassPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('classes.view');
    }

    public function manage(User $actor): bool
    {
        return $actor->can('classes.manage');
    }

    public function update(User $actor, SchoolClass $schoolClass): bool
    {
        return $actor->can('classes.manage');
    }
}
