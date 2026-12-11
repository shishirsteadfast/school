<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'student_id_code',
        'admission_roll',
        'form_number',
        'name',
        'name_bn',
        'father_name',
        'father_name_bn',
        'father_occupation',
        'father_nid',
        'father_phone',
        'father_alt_phone',
        'father_village',
        'father_post_office',
        'father_upazila',
        'father_district',
        'mother_name',
        'mother_name_bn',
        'mother_occupation',
        'mother_nid',
        'mother_phone',
        'mother_alt_phone',
        'mother_village',
        'mother_post_office',
        'mother_upazila',
        'mother_district',
        'photo_path',
        'date_of_birth',
        'birth_registration_no',
        'gender',
        'phone',
        'email',
        'address',
        'previous_school',
        'previous_result',
        'tc_number_date',
        'blood_group',
        'admission_date',
        'status',
        'restricted_notes',
        'student_signature',
        'guardian_signature',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'admission_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'student_guardian')
            ->withPivot(['relationship', 'is_primary', 'is_verified', 'verified_at', 'verified_by'])
            ->withTimestamps();
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function activeEnrollment(): HasOne
    {
        return $this->hasOne(Enrollment::class)->where('status', 'active')->latestOfMany();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(StudentStatusHistory::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(StudentAttendance::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function feeSchemes(): HasMany
    {
        return $this->hasMany(StudentFeeScheme::class);
    }

    public function feeAssignments(): HasMany
    {
        return $this->hasMany(StudentFeeAssignment::class);
    }

    public function examResults(): HasMany
    {
        return $this->hasMany(ExamStudentResult::class);
    }

    public function promotionRecords(): HasMany
    {
        return $this->hasMany(PromotionRecord::class);
    }

    public function homeworkCompletions(): HasMany
    {
        return $this->hasMany(HomeworkCompletion::class);
    }

    public function bookIssues(): HasMany
    {
        return $this->hasMany(BookIssue::class, 'borrower_student_id');
    }

    public function issuedCertificates(): HasMany
    {
        return $this->hasMany(IssuedCertificate::class);
    }

    public function admissionApplication(): HasOne
    {
        return $this->hasOne(AdmissionApplication::class, 'approved_student_id');
    }
}
