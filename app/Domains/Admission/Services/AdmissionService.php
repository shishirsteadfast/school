<?php

namespace App\Domains\Admission\Services;

use App\Domains\Audit\Services\AuditLogger;
use App\Domains\Identity\Services\UserManagementService;
use App\Domains\Settings\Services\SchoolSettingsService;
use App\Exceptions\DomainException;
use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentStatusHistory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdmissionService
{
    public function __construct(
        private readonly IdentifierGeneratorService $identifierGenerator,
        private readonly UserManagementService $userService,
        private readonly SchoolSettingsService $settings,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{type: string, file: UploadedFile}>  $documents
     */
    public function submitApplication(
        array $data,
        ?UploadedFile $photo = null,
        array $documents = [],
        ?User $actor = null
    ): AdmissionApplication {
        $session = isset($data['academic_session_id'])
            ? AcademicSession::query()->findOrFail($data['academic_session_id'])
            : AcademicSession::query()->where('is_current', true)->first();

        if (! $session || $session->status !== 'active') {
            throw new DomainException(__('No active academic session is available for admission.'), 'NO_ACTIVE_SESSION', 422);
        }

        $requestedClass = SchoolClass::query()->findOrFail($data['requested_class_id']);
        if (! $requestedClass->is_active) {
            throw new DomainException(__('Selected class is not accepting admissions.'), 'INACTIVE_CLASS', 422);
        }

        return DB::transaction(function () use ($data, $session, $requestedClass, $photo, $documents, $actor) {
            $applicationNo = $this->identifierGenerator->generateApplicationNo($session);
            $status = ($data['is_draft'] ?? false) ? 'draft' : 'submitted';

            $photoPath = null;
            if ($photo) {
                $photoName = 'photo_'.now()->format('YmdHis').'_'.Str::random(8).'.'.($photo->extension() ?: 'jpg');
                $photoPath = $photo->storeAs("admissions/{$applicationNo}", $photoName, 'local');
            }

            $application = AdmissionApplication::create([
                'application_no' => $applicationNo,
                'academic_session_id' => $session->id,
                'requested_class_id' => $requestedClass->id,
                'student_name' => $data['student_name'],
                'student_name_bn' => $data['student_name_bn'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
                'student_phone' => $data['student_phone'] ?? null,
                'guardian_name' => $data['guardian_name'],
                'guardian_name_bn' => $data['guardian_name_bn'] ?? null,
                'guardian_relationship' => $data['guardian_relationship'] ?? 'father',
                'guardian_phone' => $data['guardian_phone'],
                'guardian_email' => $data['guardian_email'] ?? null,
                'address' => $data['address'] ?? null,
                'previous_school' => $data['previous_school'] ?? null,
                'photo_path' => $photoPath,
                'extra_data' => $data['extra_data'] ?? null,
                'declaration_accepted' => (bool) ($data['declaration_accepted'] ?? true),
                'status' => $status,
                'submitted_at' => $status === 'submitted' ? now() : null,
            ]);

            foreach ($documents as $doc) {
                $file = $doc['file'];
                $storedName = 'doc_'.now()->format('YmdHis').'_'.Str::random(8).'.'.($file->extension() ?: 'pdf');
                $path = $file->storeAs("admissions/{$applicationNo}", $storedName, 'local');

                AdmissionDocument::create([
                    'admission_application_id' => $application->id,
                    'document_type' => $doc['type'],
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize() ?: 0,
                ]);
            }

            $this->auditLogger->log(
                event: 'admission.submitted',
                actor: $actor,
                auditable: $application,
                newValues: [
                    'application_no' => $application->application_no,
                    'status' => $application->status,
                    'requested_class_id' => $application->requested_class_id,
                ],
            );

            return $application->load(['academicSession', 'requestedClass', 'documents']);
        });
    }

    public function markUnderReview(AdmissionApplication $application, ?string $internalNotes, User $actor): AdmissionApplication
    {
        if (in_array($application->status, ['approved', 'rejected', 'withdrawn'], true)) {
            throw new DomainException(__('Finalized applications cannot be moved back to review.'), 'INVALID_APPLICATION_TRANSITION', 422);
        }

        $oldStatus = $application->status;
        $application->update([
            'status' => 'under_review',
            'internal_notes' => $internalNotes ?? $application->internal_notes,
        ]);

        $this->auditLogger->log(
            event: 'admission.under_review',
            actor: $actor,
            auditable: $application,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => 'under_review'],
            reason: $internalNotes,
        );

        return $application->fresh(['academicSession', 'requestedClass', 'documents']);
    }

    public function reject(AdmissionApplication $application, string $reason, ?string $internalNotes, User $actor): AdmissionApplication
    {
        if ($application->status === 'approved') {
            throw new DomainException(__('An already approved application cannot be rejected.'), 'ALREADY_APPROVED', 422);
        }

        if ($application->status === 'rejected') {
            throw new DomainException(__('Application is already rejected.'), 'ALREADY_REJECTED', 422);
        }

        $oldStatus = $application->status;

        $application->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'internal_notes' => $internalNotes ?? $application->internal_notes,
            'rejected_by' => $actor->id,
            'rejected_at' => now(),
        ]);

        $this->auditLogger->log(
            event: 'admission.rejected',
            actor: $actor,
            auditable: $application,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => 'rejected', 'rejection_reason' => $reason],
            reason: $reason,
        );

        return $application->fresh(['academicSession', 'requestedClass']);
    }

    /**
     * Atomically approve an admission application inside a DB transaction (SRS §7.3).
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function approve(AdmissionApplication $application, array $options, User $actor): array
    {
        return DB::transaction(function () use ($application, $options, $actor) {
            /** @var AdmissionApplication $locked */
            $locked = AdmissionApplication::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'approved') {
                throw new DomainException(__('Duplicate approval prevented: application is already approved.'), 'DUPLICATE_APPROVAL', 422);
            }

            if (in_array($locked->status, ['rejected', 'withdrawn'], true)) {
                throw new DomainException(__('Rejected or withdrawn applications cannot be approved.'), 'INVALID_APPLICATION_TRANSITION', 422);
            }

            $sessionId = (int) ($options['academic_session_id'] ?? $locked->academic_session_id);
            $classId = (int) ($options['school_class_id'] ?? $locked->requested_class_id);
            $sectionId = isset($options['section_id']) ? (int) $options['section_id'] : null;

            $session = AcademicSession::query()->findOrFail($sessionId);
            $schoolClass = SchoolClass::query()->findOrFail($classId);

            if (! $schoolClass->is_active) {
                throw new DomainException(__('Cannot enroll into an inactive class.'), 'INACTIVE_CLASS', 422);
            }

            if ($sectionId !== null) {
                $section = Section::query()
                    ->whereKey($sectionId)
                    ->where('school_class_id', $classId)
                    ->where('is_active', true)
                    ->first();

                if (! $section) {
                    throw new DomainException(__('Selected section is invalid or inactive for this class.'), 'INVALID_SECTION', 422);
                }
            }

            $issuedCredentials = [
                'student' => null,
                'guardian' => null,
            ];

            // 1. Create or link student profile
            if (! empty($options['existing_student_id'])) {
                $student = Student::query()->findOrFail((int) $options['existing_student_id']);
                $studentIdCode = $student->student_id_code;
                $admissionRoll = $student->admission_roll ?? $this->identifierGenerator->generateAdmissionRoll($session);
                if (! $student->admission_roll) {
                    $student->update(['admission_roll' => $admissionRoll]);
                }
            } else {
                // 2 & 3. Generate permanent Student ID and Admission Roll
                $studentIdCode = $this->identifierGenerator->generateStudentId($session);
                $admissionRoll = $this->identifierGenerator->generateAdmissionRoll($session);

                // Create Student User account (phone mandatory: student_phone or shared guardian_phone, login_id = student_id_code)
                $studentTempPassword = Str::password(10, symbols: false);
                $studentUser = $this->userService->createUser([
                    'name' => $locked->student_name,
                    'name_bn' => $locked->student_name_bn,
                    'phone' => $locked->student_phone ?: $locked->guardian_phone,
                    'email' => null,
                    'login_id' => $studentIdCode,
                    'password' => $studentTempPassword,
                    'must_change_password' => true,
                ], ['Student'], $actor);

                $issuedCredentials['student'] = [
                    'login_id' => $studentIdCode,
                    'phone' => $studentUser->phone,
                    'temporary_password' => $studentTempPassword,
                ];

                $extra = is_array($locked->extra_data) ? $locked->extra_data : [];
                $tcCombined = $extra['tc_number_date'] ?? null;
                if (! $tcCombined && (! empty($extra['tc_number']) || ! empty($extra['tc_date']))) {
                    $tcCombined = trim(implode(' / ', array_filter([$extra['tc_number'] ?? null, $extra['tc_date'] ?? null])));
                }

                $student = Student::create([
                    'user_id' => $studentUser->id,
                    'student_id_code' => $studentIdCode,
                    'admission_roll' => $admissionRoll,
                    'form_number' => $locked->application_no,
                    'name' => $locked->student_name,
                    'name_bn' => $locked->student_name_bn,
                    'father_name' => $extra['father_name'] ?? ($extra['father_name_bn'] ?? null),
                    'father_name_bn' => $extra['father_name_bn'] ?? null,
                    'father_occupation' => $extra['father_occupation'] ?? null,
                    'father_nid' => $extra['father_nid'] ?? null,
                    'father_phone' => $extra['father_phone'] ?? null,
                    'father_alt_phone' => $extra['father_alt_phone'] ?? null,
                    'father_village' => $extra['father_village'] ?? null,
                    'father_post_office' => $extra['father_post_office'] ?? null,
                    'father_upazila' => $extra['father_upazila'] ?? null,
                    'father_district' => $extra['father_district'] ?? null,
                    'mother_name' => $extra['mother_name'] ?? ($extra['mother_name_bn'] ?? null),
                    'mother_name_bn' => $extra['mother_name_bn'] ?? null,
                    'mother_occupation' => $extra['mother_occupation'] ?? null,
                    'mother_nid' => $extra['mother_nid'] ?? null,
                    'mother_phone' => $extra['mother_phone'] ?? null,
                    'mother_alt_phone' => $extra['mother_alt_phone'] ?? null,
                    'mother_village' => $extra['mother_village'] ?? null,
                    'mother_post_office' => $extra['mother_post_office'] ?? null,
                    'mother_upazila' => $extra['mother_upazila'] ?? null,
                    'mother_district' => $extra['mother_district'] ?? null,
                    'photo_path' => $locked->photo_path,
                    'date_of_birth' => $locked->date_of_birth,
                    'birth_registration_no' => $extra['birth_registration_no'] ?? null,
                    'gender' => $locked->gender,
                    'phone' => $locked->student_phone,
                    'address' => $locked->address,
                    'previous_school' => $locked->previous_school,
                    'previous_result' => $extra['previous_result'] ?? null,
                    'tc_number_date' => $tcCombined,
                    'student_signature' => $extra['student_signature'] ?? null,
                    'guardian_signature' => $extra['guardian_signature'] ?? null,
                    'admission_date' => now()->toDateString(),
                    'status' => 'active',
                ]);

                StudentStatusHistory::create([
                    'student_id' => $student->id,
                    'from_status' => 'applicant',
                    'to_status' => 'active',
                    'reason' => "Approved from application {$locked->application_no}",
                    'changed_by' => $actor->id,
                    'created_at' => now(),
                ]);
            }

            // 4 & 5. Create enrollment & optional/configured class roll
            $classRoll = isset($options['class_roll']) ? (int) $options['class_roll'] : null;
            $rollPolicy = (string) $this->settings->get('identifiers.class_roll_policy', 'auto_sequential');
            if ($classRoll === null && $rollPolicy === 'auto_sequential') {
                $classRoll = $this->identifierGenerator->nextClassRoll($sessionId, $classId, $sectionId);
            }

            $enrollment = Enrollment::create([
                'student_id' => $student->id,
                'academic_session_id' => $sessionId,
                'school_class_id' => $classId,
                'section_id' => $sectionId,
                'class_roll' => $classRoll,
                'status' => 'active',
                'enrollment_date' => now()->toDateString(),
                'source_type' => 'admission',
                'created_by' => $actor->id,
            ]);

            // 6. Guardian relationship & auto-created/linked Parent portal account
            $guardian = Guardian::query()->where('phone', $locked->guardian_phone)->first();
            if (! $guardian) {
                $guardianUser = User::query()->where('phone', $locked->guardian_phone)
                    ->whereHas('roles', fn ($q) => $q->where('name', '!=', 'Student'))
                    ->first();

                if (! $guardianUser) {
                    $guardianTempPassword = Str::password(10, symbols: false);
                    $guardianUser = $this->userService->createUser([
                        'name' => $locked->guardian_name,
                        'name_bn' => $locked->guardian_name_bn,
                        'phone' => $locked->guardian_phone,
                        'email' => $locked->guardian_email,
                        'login_id' => null,
                        'password' => $guardianTempPassword,
                        'must_change_password' => true,
                    ], ['Parent / Guardian'], $actor);

                    $issuedCredentials['guardian'] = [
                        'phone' => $guardianUser->phone,
                        'temporary_password' => $guardianTempPassword,
                    ];
                } elseif (! $guardianUser->hasRole('Parent / Guardian')) {
                    $guardianUser->assignRole('Parent / Guardian');
                }

                $guardian = Guardian::create([
                    'user_id' => $guardianUser->id,
                    'name' => $locked->guardian_name,
                    'name_bn' => $locked->guardian_name_bn,
                    'phone' => $locked->guardian_phone,
                    'email' => $locked->guardian_email,
                    'address' => $locked->address,
                    'is_active' => true,
                ]);
            }

            $student->guardians()->syncWithoutDetaching([
                $guardian->id => [
                    'relationship' => $locked->guardian_relationship,
                    'is_primary' => true,
                    'is_verified' => true,
                    'verified_at' => now(),
                    'verified_by' => $actor->id,
                ],
            ]);

            // 7, 8, 9. Update admission application approval metadata
            $locked->update([
                'status' => 'approved',
                'internal_notes' => $options['internal_notes'] ?? $locked->internal_notes,
                'approved_student_id' => $student->id,
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);

            $this->auditLogger->log(
                event: 'admission.approved',
                actor: $actor,
                auditable: $locked,
                oldValues: ['status' => $application->status],
                newValues: [
                    'status' => 'approved',
                    'student_id' => $student->id,
                    'student_id_code' => $student->student_id_code,
                    'admission_roll' => $student->admission_roll,
                    'enrollment_id' => $enrollment->id,
                ],
            );

            return [
                'application' => $locked->fresh(['academicSession', 'requestedClass', 'approvedStudent']),
                'student' => $student->load(['guardians', 'activeEnrollment.schoolClass', 'activeEnrollment.section']),
                'enrollment' => $enrollment->load(['academicSession', 'schoolClass', 'section']),
                'credentials' => $issuedCredentials,
            ];
        });
    }
}
