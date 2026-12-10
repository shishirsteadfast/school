<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentMark extends Model
{
    protected $fillable = [
        'exam_id',
        'exam_subject_id',
        'exam_mark_component_id',
        'student_id',
        'enrollment_id',
        'marks_obtained',
        'is_absent',
        'remarks',
        'entered_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'marks_obtained' => 'decimal:2',
            'is_absent' => 'boolean',
        ];
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(ExamMarkComponent::class, 'exam_mark_component_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
