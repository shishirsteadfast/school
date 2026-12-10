<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeScheme extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_bn',
        'code',
        'description',
        'benefit_type',
        'effective_from',
        'effective_to',
        'applicable_session_id',
        'applicable_class_id',
        'requires_approval',
        'priority',
        'max_discount_cap',
        'allow_stacking',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_to' => 'date',
            'requires_approval' => 'boolean',
            'priority' => 'integer',
            'max_discount_cap' => 'decimal:2',
            'allow_stacking' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function rules(): HasMany
    {
        return $this->hasMany(FeeSchemeRule::class);
    }

    public function studentAssignments(): HasMany
    {
        return $this->hasMany(StudentFeeScheme::class);
    }
}
