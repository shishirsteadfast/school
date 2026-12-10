<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookIssue extends Model
{
    protected $fillable = [
        'book_id',
        'borrower_type',
        'borrower_student_id',
        'borrower_user_id',
        'issue_date',
        'due_date',
        'return_date',
        'fine_amount',
        'status',
        'remarks',
        'issued_by',
        'returned_by',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'return_date' => 'date',
            'fine_amount' => 'decimal:2',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'borrower_student_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_user_id');
    }
}
