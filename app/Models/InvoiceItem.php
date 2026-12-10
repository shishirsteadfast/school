<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id',
        'student_fee_assignment_id',
        'fee_type_id',
        'period_key',
        'description',
        'base_amount',
        'discount_amount',
        'payable_amount',
        'applied_scheme_id',
        'calculation_snapshot',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'base_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'payable_amount' => 'decimal:2',
            'calculation_snapshot' => 'array',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }

    public function appliedScheme(): BelongsTo
    {
        return $this->belongsTo(FeeScheme::class, 'applied_scheme_id');
    }
}
