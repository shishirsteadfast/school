<?php

namespace App\Policies;

use App\Models\AdmissionApplication;
use App\Models\User;

class AdmissionApplicationPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('admissions.view');
    }

    public function view(User $actor, AdmissionApplication $application): bool
    {
        return $actor->can('admissions.view');
    }

    public function review(User $actor, AdmissionApplication $application): bool
    {
        return $actor->can('admissions.review');
    }

    public function approve(User $actor, AdmissionApplication $application): bool
    {
        return $actor->can('admissions.approve');
    }

    public function reject(User $actor, AdmissionApplication $application): bool
    {
        return $actor->can('admissions.reject');
    }
}
