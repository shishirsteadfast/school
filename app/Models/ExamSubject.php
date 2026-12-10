<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSubject extends Model
{
    protected $fillable = [
        'exam_id',
        'subject_id',
        'full_marks',
        'pass_marks',
        'is_optional',
        'include_in_total',
        'marks_status',
        'submitted_by',
        'submitted_at',
        'verified_by',
        'verified_at',
        'display_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'full_marks' => 'decimal:2',
            'pass_marks' => 'decimal:2',
            'is_optional' => 'boolean',
            'include_in_total' => 'boolean',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'display_order' => 'integer',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function components(): HasMany
    {
        return $this->hasMany(ExamMarkComponent::class)->orderBy('sort_order');
    }
}
