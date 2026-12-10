<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IssuedCertificate extends Model
{
    protected $fillable = [
        'certificate_number',
        'certificate_template_id',
        'student_id',
        'academic_session_id',
        'issue_date',
        'rendered_body',
        'rendered_body_bn',
        'student_snapshot',
        'status',
        'issued_by',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'student_snapshot' => 'array',
            'cancelled_at' => 'datetime',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(CertificateTemplate::class, 'certificate_template_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
