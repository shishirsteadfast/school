<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    protected $fillable = [
        'academic_session_id',
        'school_class_id',
        'exam_type_id',
        'grading_scale_id',
        'name',
        'name_bn',
        'start_date',
        'end_date',
        'pass_policy',
        'optional_subject_policy',
        'absent_policy',
        'rounding_mode',
        'ranking_scope',
        'ranking_metric',
        'tie_handling',
        'allow_failed_in_merit',
        'public_lookup_enabled',
        'status',
        'approved_by',
        'approved_at',
        'published_by',
        'published_at',
        'unpublished_by',
        'unpublished_at',
        'unpublish_reason',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'allow_failed_in_merit' => 'boolean',
            'public_lookup_enabled' => 'boolean',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
            'unpublished_at' => 'datetime',
        ];
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class);
    }

    public function gradingScale(): BelongsTo
    {
        return $this->belongsTo(GradingScale::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(ExamSubject::class)->orderBy('display_order');
    }

    public function studentResults(): HasMany
    {
        return $this->hasMany(ExamStudentResult::class);
    }
}
