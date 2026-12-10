<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamMarkComponent extends Model
{
    protected $fillable = [
        'exam_subject_id',
        'name',
        'name_bn',
        'code',
        'max_marks',
        'pass_marks',
        'weight',
        'sort_order',
        'is_enabled',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_marks' => 'decimal:2',
            'pass_marks' => 'decimal:2',
            'weight' => 'decimal:4',
            'sort_order' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    public function examSubject(): BelongsTo
    {
        return $this->belongsTo(ExamSubject::class);
    }
}
