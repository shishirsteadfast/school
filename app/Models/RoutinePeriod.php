<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoutinePeriod extends Model
{
    protected $fillable = [
        'name',
        'name_bn',
        'period_number',
        'start_time',
        'end_time',
        'is_break',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_number' => 'integer',
            'is_break' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
