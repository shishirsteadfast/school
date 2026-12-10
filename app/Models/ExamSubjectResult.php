<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamSubjectResult extends Model
{
    protected $fillable = [
        'exam_student_result_id',
        'exam_subject_id',
        'subject_id',
        'is_optional',
        'is_absent',
        'marks_obtained',
        'full_marks',
        'percentage',
        'letter_grade',
        'grade_point',
        'is_passed',
        'component_breakdown',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_optional' => 'boolean',
            'is_absent' => 'boolean',
            'marks_obtained' => 'decimal:2',
            'full_marks' => 'decimal:2',
            'percentage' => 'decimal:2',
            'grade_point' => 'decimal:2',
            'is_passed' => 'boolean',
            'component_breakdown' => 'array',
        ];
    }

    public function studentResult(): BelongsTo
    {
        return $this->belongsTo(ExamStudentResult::class, 'exam_student_result_id');
    }

    public function examSubject(): BelongsTo
    {
        return $this->belongsTo(ExamSubject::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
