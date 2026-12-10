<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionRule extends Model
{
    protected $fillable = [
        'name',
        'name_bn',
        'source_session_id',
        'destination_session_id',
        'source_class_id',
        'destination_class_id',
        'is_graduation',
        'minimum_gpa',
        'minimum_percentage',
        'max_failed_subjects',
        'require_all_compulsory_pass',
        'allow_conditional_promotion',
        'repeat_on_fail',
        'require_approved_final_result',
        'roll_generation_policy',
        'version',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_graduation' => 'boolean',
            'minimum_gpa' => 'decimal:2',
            'minimum_percentage' => 'decimal:2',
            'max_failed_subjects' => 'integer',
            'require_all_compulsory_pass' => 'boolean',
            'allow_conditional_promotion' => 'boolean',
            'repeat_on_fail' => 'boolean',
            'require_approved_final_result' => 'boolean',
            'version' => 'integer',
            'is_active' => 'boolean',
        ];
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
