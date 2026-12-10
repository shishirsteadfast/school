<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('students.view');
    }

    public function view(User $actor, Student $student): bool
    {
        if ($actor->can('students.view')) {
            return true;
        }

        if ($student->user_id === $actor->id) {
            return true;
        }

        return $student->guardians()
            ->where('guardians.user_id', $actor->id)
            ->wherePivot('is_verified', true)
            ->exists();
    }

    public function create(User $actor): bool
    {
        return $actor->can('students.create');
    }

    public function update(User $actor, Student $student): bool
    {
        return $actor->can('students.update');
    }

    public function transfer(User $actor, Student $student): bool
    {
        return $actor->can('students.transfer');
    }
}
