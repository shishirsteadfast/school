<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoutineEntry extends Model
{
    protected $fillable = [
        'class_routine_id',
        'school_day_id',
        'routine_period_id',
        'subject_id',
        'teacher_id',
        'room_number',
    ];

    public function routine(): BelongsTo
    {
        return $this->belongsTo(ClassRoutine::class, 'class_routine_id');
    }

    public function day(): BelongsTo
    {
        return $this->belongsTo(SchoolDay::class, 'school_day_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(RoutinePeriod::class, 'routine_period_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
