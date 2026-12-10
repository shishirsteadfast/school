<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_no',
        'academic_session_id',
        'requested_class_id',
        'student_name',
        'student_name_bn',
        'date_of_birth',
        'gender',
        'student_phone',
        'guardian_name',
        'guardian_name_bn',
        'guardian_relationship',
        'guardian_phone',
        'guardian_email',
        'address',
        'previous_school',
        'photo_path',
        'extra_data',
        'declaration_accepted',
        'status',
        'internal_notes',
        'rejection_reason',
        'admission_fee_status',
        'approved_student_id',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'submitted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'extra_data' => 'array',
            'declaration_accepted' => 'boolean',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function requestedClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'requested_class_id');
    }

    public function approvedStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'approved_student_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(AdmissionDocument::class);
    }
}
