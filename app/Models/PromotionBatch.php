<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromotionBatch extends Model
{
    protected $fillable = [
        'promotion_rule_id',
        'source_session_id',
        'destination_session_id',
        'source_class_id',
        'destination_class_id',
        'exam_id',
        'rule_snapshot',
        'executed_by',
        'executed_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rule_snapshot' => 'array',
            'executed_at' => 'datetime',
        ];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(PromotionRule::class, 'promotion_rule_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(PromotionRecord::class);
    }

    public function sourceSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'source_session_id');
    }

    public function destinationSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'destination_session_id');
    }

    public function sourceClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'source_class_id');
    }

    public function destinationClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'destination_class_id');
    }
}
