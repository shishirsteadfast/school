<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradingScaleRange extends Model
{
    protected $fillable = [
        'grading_scale_id',
        'letter_grade',
        'grade_point',
        'min_percentage',
        'max_percentage',
        'is_passing',
        'remarks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grade_point' => 'decimal:2',
            'min_percentage' => 'decimal:2',
            'max_percentage' => 'decimal:2',
            'is_passing' => 'boolean',
        ];
    }

    public function scale(): BelongsTo
    {
        return $this->belongsTo(GradingScale::class, 'grading_scale_id');
    }
}
