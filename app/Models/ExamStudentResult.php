<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamStudentResult extends Model
{
    protected $fillable = [
        'exam_id',
        'student_id',
        'enrollment_id',
        'exam_roll',
        'total_marks_obtained',
        'total_full_marks',
        'percentage',
        'gpa',
        'gpa_without_optional',
        'letter_grade',
        'result_status',
        'failed_subject_count',
        'merit_position',
        'section_merit_position',
        'calculation_snapshot',
        'calculated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_marks_obtained' => 'decimal:2',
            'total_full_marks' => 'decimal:2',
            'percentage' => 'decimal:2',
            'gpa' => 'decimal:2',
            'gpa_without_optional' => 'decimal:2',
            'failed_subject_count' => 'integer',
            'merit_position' => 'integer',
            'section_merit_position' => 'integer',
            'calculation_snapshot' => 'array',
            'calculated_at' => 'datetime',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function subjectResults(): HasMany
    {
        return $this->hasMany(ExamSubjectResult::class);
    }
}
