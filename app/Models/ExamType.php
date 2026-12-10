<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamType extends Model
{
    protected $fillable = [
        'name',
        'name_bn',
        'code',
        'description',
        'is_final_exam',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_final_exam' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
