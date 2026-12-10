<?php

namespace App\Policies;

use App\Models\AcademicSession;
use App\Models\User;

class AcademicSessionPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('sessions.view');
    }

    public function manage(User $actor): bool
    {
        return $actor->can('sessions.manage');
    }

    public function update(User $actor, AcademicSession $session): bool
    {
        return $actor->can('sessions.manage');
    }
}
