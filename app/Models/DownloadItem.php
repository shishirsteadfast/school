<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DownloadItem extends Model
{
    protected $fillable = [
        'title',
        'title_bn',
        'category',
        'description',
        'file_path',
        'mime_type',
        'file_size',
        'is_published',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }
}
