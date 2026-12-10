<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_bn',
        'code',
        'category',
        'collection_frequency',
        'default_amount',
        'is_mandatory',
        'is_refundable',
        'is_discount_eligible',
        'late_fee_enabled',
        'late_fee_type',
        'late_fee_amount',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_amount' => 'decimal:2',
            'late_fee_amount' => 'decimal:2',
            'is_mandatory' => 'boolean',
            'is_refundable' => 'boolean',
            'is_discount_eligible' => 'boolean',
            'late_fee_enabled' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
