<?php

namespace App\Domains\Student\Services;

use App\Domains\Admission\Services\IdentifierGeneratorService;
use App\Domains\Audit\Services\AuditLogger;
use App\Domains\Identity\Services\UserManagementService;
use App\Exceptions\DomainException;
use App\Models\AcademicSession;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentStatusHistory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StudentService
{
    public function __construct(
        private readonly IdentifierGeneratorService $identifierGenerator,
        private readonly UserManagementService $userService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Direct student admission/creation by authorized staff.
     *
     * @param  array<string, mixed>  $data
     */
    public function createStudent(array $data, User $actor, ?UploadedFile $photo = null): Student
    {
        return DB::transaction(function () use ($data, $actor, $photo) {
            $session = AcademicSession::query()->findOrFail($data['academic_session_id']);
            $schoolClass = SchoolClass::query()->findOrFail($data['school_class_id']);

            if (! $schoolClass->is_active) {
                throw new DomainException(__('Cannot enroll into an inactive class.'), 'INACTIVE_CLASS', 422);
            }

            $sectionId = isset($data['section_id']) && $data['section_id'] !== '' ? (int) $data['section_id'] : null;
            if ($sectionId !== null) {
                $validSection = Section::query()
                    ->whereKey($sectionId)
                    ->where('school_class_id', $schoolClass->id)
                    ->where('is_active', true)
                    ->exists();
                if (! $validSection) {
                    throw new DomainException(__('Invalid or inactive section for selected class.'), 'INVALID_SECTION', 422);
                }
            }

            $studentIdCode = $this->identifierGenerator->generateStudentId($session);
            $admissionRoll = $data['admission_roll'] ?? $this->identifierGenerator->generateAdmissionRoll($session);
            $formNumber = ! empty($data['form_number'])
                ? trim((string) $data['form_number'])
                : $this->identifierGenerator->generateFormNumber($session);

            $resolvedAddress = ! empty($data['address'])
                ? (string) $data['address']
                : $this->composeAddressFromParts($data);

            $guardianInput = $this->resolvePrimaryGuardianInput($data, $resolvedAddress);
            $contactPhone = $data['phone'] ?? ($guardianInput['phone'] ?: ($data['father_phone'] ?? $data['mother_phone'] ?? ''));

            $tempPass = ! empty($data['password']) ? (string) $data['password'] : Str::password(10, symbols: false);
            $mustChangePassword = array_key_exists('must_change_password', $data)
                ? (bool) $data['must_change_password']
                : empty($data['password']);
            $user = $this->userService->createUser([
                'name' => $data['name'],
                'name_bn' => $data['name_bn'] ?? null,
                'phone' => $contactPhone,
                'email' => $data['email'] ?? null,
                'login_id' => $studentIdCode,
                'password' => $tempPass,
                'must_change_password' => $mustChangePassword,
            ], ['Student'], $actor);

            $student = Student::create([
                'user_id' => $user->id,
                'student_id_code' => $studentIdCode,
                'admission_roll' => $admissionRoll,
                'form_number' => $formNumber,
                'name' => $data['name'],
                'name_bn' => $data['name_bn'] ?? null,
                'father_name' => $data['father_name'] ?? null,
                'father_name_bn' => $data['father_name_bn'] ?? null,
                'father_occupation' => $data['father_occupation'] ?? null,
                'father_nid' => $data['father_nid'] ?? null,
                'father_phone' => $data['father_phone'] ?? null,
                'father_alt_phone' => $data['father_alt_phone'] ?? null,
                'father_village' => $data['father_village'] ?? null,
                'father_post_office' => $data['father_post_office'] ?? null,
                'father_upazila' => $data['father_upazila'] ?? null,
                'father_district' => $data['father_district'] ?? null,
                'mother_name' => $data['mother_name'] ?? null,
                'mother_name_bn' => $data['mother_name_bn'] ?? null,
                'mother_occupation' => $data['mother_occupation'] ?? null,
                'mother_nid' => $data['mother_nid'] ?? null,
                'mother_phone' => $data['mother_phone'] ?? null,
                'mother_alt_phone' => $data['mother_alt_phone'] ?? null,
                'mother_village' => $data['mother_village'] ?? null,
                'mother_post_office' => $data['mother_post_office'] ?? null,
                'mother_upazila' => $data['mother_upazila'] ?? null,
                'mother_district' => $data['mother_district'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'birth_registration_no' => $data['birth_registration_no'] ?? null,
                'gender' => $data['gender'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'address' => $resolvedAddress,
                'previous_school' => $data['previous_school'] ?? null,
                'previous_result' => $data['previous_result'] ?? null,
                'tc_number_date' => $data['tc_number_date'] ?? null,
                'blood_group' => $data['blood_group'] ?? null,
                'admission_date' => $data['admission_date'] ?? now()->toDateString(),
                'status' => 'active',
                'restricted_notes' => $data['restricted_notes'] ?? null,
                'student_signature' => $data['student_signature'] ?? null,
                'guardian_signature' => $data['guardian_signature'] ?? null,
            ]);

            if ($photo !== null) {
                $photoName = 'photo_'.now()->format('YmdHis').'_'.Str::random(8).'.'.($photo->extension() ?: 'jpg');
                $photoPath = $photo->storeAs("students/{$student->id}", $photoName, 'local');
                $student->update(['photo_path' => $photoPath]);
            }

            StudentStatusHistory::create([
                'student_id' => $student->id,
                'from_status' => null,
                'to_status' => 'active',
                'reason' => 'Direct student creation',
                'changed_by' => $actor->id,
                'created_at' => now(),
            ]);

            $classRoll = isset($data['class_roll']) && $data['class_roll'] !== ''
                ? (int) $data['class_roll']
                : $this->identifierGenerator->nextClassRoll($session->id, $schoolClass->id, $sectionId);

            $rollTaken = Enrollment::query()
                ->where('academic_session_id', $session->id)
                ->where('school_class_id', $schoolClass->id)
                ->when($sectionId === null, fn ($q) => $q->whereNull('section_id'), fn ($q) => $q->where('section_id', $sectionId))
                ->where('class_roll', $classRoll)
                ->where('status', 'active')
                ->lockForUpdate()
                ->exists();

            if ($rollTaken) {
                throw new DomainException(__('Class roll is already taken in this session/class/section.'), 'DUPLICATE_CLASS_ROLL', 422);
            }

            Enrollment::create([
                'student_id' => $student->id,
                'academic_session_id' => $session->id,
                'school_class_id' => $schoolClass->id,
                'section_id' => $sectionId,
                'class_roll' => $classRoll,
                'status' => 'active',
                'enrollment_date' => $data['admission_date'] ?? now()->toDateString(),
                'source_type' => 'manual',
                'created_by' => $actor->id,
            ]);

            if (! empty($guardianInput['phone']) && ! empty($guardianInput['name'])) {
                $guardianData = [
                    'name' => $guardianInput['name'],
                    'name_bn' => $guardianInput['name_bn'],
                    'phone' => $guardianInput['phone'],
                    'email' => $data['guardian_email'] ?? null,
                    'occupation' => $guardianInput['occupation'],
                    'nid_number' => $guardianInput['nid_number'],
                    'address' => $guardianInput['address'],
                    'relationship' => $guardianInput['relationship'],
                    'is_primary' => true,
                    'is_verified' => true,
                ];

                if (! empty($data['guardian_password'])) {
                    $guardianData['password'] = (string) $data['guardian_password'];
                }

                if (array_key_exists('guardian_must_change_password', $data)) {
                    $guardianData['must_change_password'] = (bool) $data['guardian_must_change_password'];
                }

                $this->linkGuardian($student, $guardianData, $actor);
            }

            $this->auditLogger->log(
                event: 'student.created',
                actor: $actor,
                auditable: $student,
                newValues: ['student_id_code' => $student->student_id_code, 'form_number' => $student->form_number, 'name' => $student->name],
            );

            return $student->load(['guardians', 'activeEnrollment.schoolClass', 'activeEnrollment.section', 'activeEnrollment.academicSession']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(Student $student, array $data, User $actor, ?UploadedFile $photo = null): Student
    {
        return DB::transaction(function () use ($student, $data, $actor, $photo) {
            $old = $student->only([
                'form_number', 'name', 'name_bn', 'birth_registration_no', 'phone', 'email', 'address',
                'date_of_birth', 'gender', 'blood_group', 'father_name', 'father_name_bn', 'mother_name',
                'mother_name_bn', 'previous_school', 'previous_result', 'tc_number_date',
            ]);

            $resolvedAddress = array_key_exists('address', $data) && ! empty($data['address'])
                ? (string) $data['address']
                : ($this->composeAddressFromParts(array_merge($student->only([
                    'father_village', 'father_post_office', 'father_upazila', 'father_district',
                    'mother_village', 'mother_post_office', 'mother_upazila', 'mother_district',
                ]), $data)) ?: $student->address);

            $student->update([
                'form_number' => array_key_exists('form_number', $data) && ! empty($data['form_number']) ? trim((string) $data['form_number']) : $student->form_number,
                'admission_roll' => array_key_exists('admission_roll', $data) && ! empty($data['admission_roll']) ? trim((string) $data['admission_roll']) : $student->admission_roll,
                'name' => $data['name'] ?? $student->name,
                'name_bn' => array_key_exists('name_bn', $data) ? $data['name_bn'] : $student->name_bn,
                'birth_registration_no' => array_key_exists('birth_registration_no', $data) ? $data['birth_registration_no'] : $student->birth_registration_no,
                'date_of_birth' => array_key_exists('date_of_birth', $data) ? $data['date_of_birth'] : $student->date_of_birth,
                'gender' => array_key_exists('gender', $data) ? $data['gender'] : $student->gender,
                'phone' => array_key_exists('phone', $data) ? $data['phone'] : $student->phone,
                'email' => array_key_exists('email', $data) ? $data['email'] : $student->email,
                'address' => $resolvedAddress,
                'blood_group' => array_key_exists('blood_group', $data) ? $data['blood_group'] : $student->blood_group,
                'admission_date' => array_key_exists('admission_date', $data) && ! empty($data['admission_date']) ? $data['admission_date'] : $student->admission_date,
                'restricted_notes' => array_key_exists('restricted_notes', $data) ? $data['restricted_notes'] : $student->restricted_notes,
                'father_name' => array_key_exists('father_name', $data) ? $data['father_name'] : $student->father_name,
                'father_name_bn' => array_key_exists('father_name_bn', $data) ? $data['father_name_bn'] : $student->father_name_bn,
                'father_occupation' => array_key_exists('father_occupation', $data) ? $data['father_occupation'] : $student->father_occupation,
                'father_nid' => array_key_exists('father_nid', $data) ? $data['father_nid'] : $student->father_nid,
                'father_phone' => array_key_exists('father_phone', $data) ? $data['father_phone'] : $student->father_phone,
                'father_alt_phone' => array_key_exists('father_alt_phone', $data) ? $data['father_alt_phone'] : $student->father_alt_phone,
                'father_village' => array_key_exists('father_village', $data) ? $data['father_village'] : $student->father_village,
                'father_post_office' => array_key_exists('father_post_office', $data) ? $data['father_post_office'] : $student->father_post_office,
                'father_upazila' => array_key_exists('father_upazila', $data) ? $data['father_upazila'] : $student->father_upazila,
                'father_district' => array_key_exists('father_district', $data) ? $data['father_district'] : $student->father_district,
                'mother_name' => array_key_exists('mother_name', $data) ? $data['mother_name'] : $student->mother_name,
                'mother_name_bn' => array_key_exists('mother_name_bn', $data) ? $data['mother_name_bn'] : $student->mother_name_bn,
                'mother_occupation' => array_key_exists('mother_occupation', $data) ? $data['mother_occupation'] : $student->mother_occupation,
                'mother_nid' => array_key_exists('mother_nid', $data) ? $data['mother_nid'] : $student->mother_nid,
                'mother_phone' => array_key_exists('mother_phone', $data) ? $data['mother_phone'] : $student->mother_phone,
                'mother_alt_phone' => array_key_exists('mother_alt_phone', $data) ? $data['mother_alt_phone'] : $student->mother_alt_phone,
                'mother_village' => array_key_exists('mother_village', $data) ? $data['mother_village'] : $student->mother_village,
                'mother_post_office' => array_key_exists('mother_post_office', $data) ? $data['mother_post_office'] : $student->mother_post_office,
                'mother_upazila' => array_key_exists('mother_upazila', $data) ? $data['mother_upazila'] : $student->mother_upazila,
                'mother_district' => array_key_exists('mother_district', $data) ? $data['mother_district'] : $student->mother_district,
                'previous_school' => array_key_exists('previous_school', $data) ? $data['previous_school'] : $student->previous_school,
                'previous_result' => array_key_exists('previous_result', $data) ? $data['previous_result'] : $student->previous_result,
                'tc_number_date' => array_key_exists('tc_number_date', $data) ? $data['tc_number_date'] : $student->tc_number_date,
                'student_signature' => array_key_exists('student_signature', $data) ? $data['student_signature'] : $student->student_signature,
                'guardian_signature' => array_key_exists('guardian_signature', $data) ? $data['guardian_signature'] : $student->guardian_signature,
            ]);

            if (filter_var($data['remove_photo'] ?? false, FILTER_VALIDATE_BOOLEAN) && $photo === null) {
                if ($student->photo_path && str_starts_with($student->photo_path, "students/{$student->id}/")) {
                    Storage::disk('local')->delete($student->photo_path);
                }
                $student->update(['photo_path' => null]);
            }

            if ($photo !== null) {
                if ($student->photo_path && str_starts_with($student->photo_path, "students/{$student->id}/")) {
                    Storage::disk('local')->delete($student->photo_path);
                }
                $photoName = 'photo_'.now()->format('YmdHis').'_'.Str::random(8).'.'.($photo->extension() ?: 'jpg');
                $photoPath = $photo->storeAs("students/{$student->id}", $photoName, 'local');
                $student->update(['photo_path' => $photoPath]);
            }

            if ($student->user) {
                $student->user->forceFill([
                    'name' => $student->name,
                    'name_bn' => $student->name_bn,
                ])->save();
            }

            if (! empty($data['school_class_id'])) {
                $this->syncActiveEnrollmentOnUpdate($student, $data, $actor);
            }

            $this->auditLogger->log(
                event: 'student.updated',
                actor: $actor,
                auditable: $student,
                oldValues: $old,
                newValues: $student->only([
                    'form_number', 'name', 'name_bn', 'birth_registration_no', 'phone', 'email', 'address',
                    'date_of_birth', 'gender', 'blood_group', 'father_name', 'father_name_bn', 'mother_name',
                    'mother_name_bn', 'previous_school', 'previous_result', 'tc_number_date',
                ]),
            );

            return $student->fresh(['guardians', 'activeEnrollment.schoolClass', 'activeEnrollment.section', 'activeEnrollment.academicSession']);
        });
    }

    public function transitionStatus(
        Student $student,
        string $toStatus,
        string $reason,
        ?string $transferDate,
        ?string $destinationSchool,
        User $actor
    ): Student {
        $allowed = ['applicant', 'active', 'inactive', 'transferred', 'graduated', 'withdrawn'];
        if (! in_array($toStatus, $allowed, true)) {
            throw new DomainException(__('Invalid student status.'), 'INVALID_STUDENT_STATUS', 422);
        }

        if ($student->status === $toStatus) {
            throw new DomainException(__('Student already has this status.'), 'UNCHANGED_STATUS', 422);
        }

        return DB::transaction(function () use ($student, $toStatus, $reason, $transferDate, $destinationSchool, $actor) {
            $fromStatus = $student->status;
            $student->update(['status' => $toStatus]);

            StudentStatusHistory::create([
                'student_id' => $student->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'reason' => $reason,
                'transfer_date' => $transferDate,
                'destination_school' => $destinationSchool,
                'changed_by' => $actor->id,
                'created_at' => now(),
            ]);

            if (in_array($toStatus, ['transferred', 'withdrawn', 'graduated', 'inactive'], true)) {
                $enrollmentStatus = match ($toStatus) {
                    'transferred' => 'transferred',
                    'graduated' => 'graduated',
                    'withdrawn' => 'withdrawn',
                    default => 'inactive',
                };
                $student->enrollments()->where('status', 'active')->update(['status' => $enrollmentStatus]);
            }

            $this->auditLogger->log(
                event: 'student.status_changed',
                actor: $actor,
                auditable: $student,
                oldValues: ['status' => $fromStatus],
                newValues: [
                    'status' => $toStatus,
                    'transfer_date' => $transferDate,
                    'destination_school' => $destinationSchool,
                ],
                reason: $reason,
            );

            return $student->fresh(['statusHistories', 'enrollments']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function linkGuardian(Student $student, array $data, User $actor): Guardian
    {
        return DB::transaction(function () use ($student, $data, $actor) {
            $guardian = Guardian::query()->where('phone', $data['phone'])->first();

            if (! $guardian) {
                $guardianUser = User::query()
                    ->where('phone', $data['phone'])
                    ->whereHas('roles', fn ($q) => $q->where('name', '!=', 'Student'))
                    ->first();

                if (! $guardianUser && ($data['create_portal_account'] ?? true)) {
                    $guardianUserData = [
                        'name' => $data['name'],
                        'name_bn' => $data['name_bn'] ?? null,
                        'phone' => $data['phone'],
                        'email' => $data['email'] ?? null,
                    ];

                    if (! empty($data['password'])) {
                        $guardianUserData['password'] = (string) $data['password'];
                    }

                    if (array_key_exists('must_change_password', $data)) {
                        $guardianUserData['must_change_password'] = (bool) $data['must_change_password'];
                    }

                    $guardianUser = $this->userService->createUser($guardianUserData, ['Parent / Guardian'], $actor);
                }

                $guardian = Guardian::create([
                    'user_id' => $guardianUser?->id,
                    'name' => $data['name'],
                    'name_bn' => $data['name_bn'] ?? null,
                    'phone' => $data['phone'],
                    'email' => $data['email'] ?? null,
                    'occupation' => $data['occupation'] ?? null,
                    'nid_number' => $data['nid_number'] ?? null,
                    'address' => $data['address'] ?? null,
                    'is_active' => true,
                ]);
            }

            $isPrimary = (bool) ($data['is_primary'] ?? false);
            if ($isPrimary) {
                DB::table('student_guardian')
                    ->where('student_id', $student->id)
                    ->update(['is_primary' => false]);
            }

            $isVerified = (bool) ($data['is_verified'] ?? false);

            $student->guardians()->syncWithoutDetaching([
                $guardian->id => [
                    'relationship' => $data['relationship'],
                    'is_primary' => $isPrimary,
                    'is_verified' => $isVerified,
                    'verified_at' => $isVerified ? now() : null,
                    'verified_by' => $isVerified ? $actor->id : null,
                ],
            ]);

            $this->auditLogger->log(
                event: 'student.guardian_linked',
                actor: $actor,
                auditable: $student,
                newValues: [
                    'guardian_id' => $guardian->id,
                    'relationship' => $data['relationship'],
                    'is_verified' => $isVerified,
                ],
            );

            return $guardian->fresh();
        });
    }

    public function verifyGuardianLink(Student $student, Guardian $guardian, bool $isVerified, User $actor): void
    {
        if (! $student->guardians()->where('guardians.id', $guardian->id)->exists()) {
            throw new DomainException(__('Guardian is not linked to this student.'), 'GUARDIAN_NOT_LINKED', 404);
        }

        $student->guardians()->updateExistingPivot($guardian->id, [
            'is_verified' => $isVerified,
            'verified_at' => $isVerified ? now() : null,
            'verified_by' => $isVerified ? $actor->id : null,
        ]);

        $this->auditLogger->log(
            event: $isVerified ? 'student.guardian_verified' : 'student.guardian_unverified',
            actor: $actor,
            auditable: $student,
            newValues: ['guardian_id' => $guardian->id, 'is_verified' => $isVerified],
        );
    }

    public function uploadDocument(
        Student $student,
        string $title,
        ?string $type,
        UploadedFile $file,
        User $actor
    ): StudentDocument {
        $filename = 'doc_'.now()->format('YmdHis').'_'.Str::random(8).'.'.($file->extension() ?: 'pdf');
        $path = $file->storeAs("students/{$student->id}", $filename, 'local');

        $doc = StudentDocument::create([
            'student_id' => $student->id,
            'title' => $title,
            'document_type' => $type,
            'file_path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize() ?: 0,
            'uploaded_by' => $actor->id,
        ]);

        $this->auditLogger->log(
            event: 'student.document_uploaded',
            actor: $actor,
            auditable: $student,
            newValues: ['document_id' => $doc->id, 'title' => $title],
        );

        return $doc;
    }

    /**
     * Create or assign an enrollment for a student in a session/class/section.
     *
     * @param  array<string, mixed>  $data
     */
    public function enroll(Student $student, array $data, User $actor): Enrollment
    {
        return DB::transaction(function () use ($student, $data, $actor) {
            $sessionId = (int) $data['academic_session_id'];
            $classId = (int) $data['school_class_id'];
            $sectionId = isset($data['section_id']) ? (int) $data['section_id'] : null;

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
                    throw new DomainException(__('Invalid or inactive section for this class.'), 'INVALID_SECTION', 422);
                }
            }

            $alreadyActiveInSession = Enrollment::query()
                ->where('student_id', $student->id)
                ->where('academic_session_id', $sessionId)
                ->where('status', 'active')
                ->exists();

            if ($alreadyActiveInSession) {
                throw new DomainException(__('Student already has an active enrollment in this session.'), 'DUPLICATE_ACTIVE_ENROLLMENT', 422);
            }

            $classRoll = isset($data['class_roll'])
                ? (int) $data['class_roll']
                : $this->identifierGenerator->nextClassRoll($sessionId, $classId, $sectionId);

            $rollTaken = Enrollment::query()
                ->where('academic_session_id', $sessionId)
                ->where('school_class_id', $classId)
                ->when($sectionId === null, fn ($q) => $q->whereNull('section_id'), fn ($q) => $q->where('section_id', $sectionId))
                ->where('class_roll', $classRoll)
                ->where('status', 'active')
                ->lockForUpdate()
                ->exists();

            if ($rollTaken) {
                throw new DomainException(__('Class roll is already taken in this session/class/section.'), 'DUPLICATE_CLASS_ROLL', 422);
            }

            $enrollment = Enrollment::create([
                'student_id' => $student->id,
                'academic_session_id' => $sessionId,
                'school_class_id' => $classId,
                'section_id' => $sectionId,
                'class_roll' => $classRoll,
                'status' => 'active',
                'enrollment_date' => $data['enrollment_date'] ?? now()->toDateString(),
                'source_type' => $data['source_type'] ?? 'manual',
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->auditLogger->log(
                event: 'student.enrolled',
                actor: $actor,
                auditable: $student,
                newValues: $enrollment->toArray(),
            );

            return $enrollment->load(['academicSession', 'schoolClass', 'section']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function composeAddressFromParts(array $data): ?string
    {
        $village = $data['father_village'] ?? $data['mother_village'] ?? null;
        $postOffice = $data['father_post_office'] ?? $data['mother_post_office'] ?? null;
        $upazila = $data['father_upazila'] ?? $data['mother_upazila'] ?? null;
        $district = $data['father_district'] ?? $data['mother_district'] ?? null;

        $parts = array_filter([
            $village ? "গ্রাম: {$village}" : null,
            $postOffice ? "ডাকঘর: {$postOffice}" : null,
            $upazila ? "উপজেলা: {$upazila}" : null,
            $district ? "জেলা: {$district}" : null,
        ]);

        return $parts !== [] ? implode(', ', $parts) : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{name: ?string, name_bn: ?string, phone: ?string, relationship: string, occupation: ?string, nid_number: ?string, address: ?string}
     */
    private function resolvePrimaryGuardianInput(array $data, ?string $fallbackAddress): array
    {
        $explicitName = $data['guardian_name'] ?? null;
        $explicitPhone = $data['guardian_phone'] ?? null;
        $primaryChoice = $data['primary_guardian'] ?? null;

        if (! $primaryChoice && $explicitName && $explicitPhone) {
            return [
                'name' => $explicitName,
                'name_bn' => $data['guardian_name_bn'] ?? null,
                'phone' => $explicitPhone,
                'relationship' => $data['guardian_relationship'] ?? 'father',
                'occupation' => null,
                'nid_number' => null,
                'address' => $fallbackAddress,
            ];
        }

        if ($primaryChoice === 'mother' || (! $primaryChoice && empty($data['father_phone']) && ! empty($data['mother_phone']))) {
            return [
                'name' => $explicitName ?: ($data['mother_name'] ?? ($data['mother_name_bn'] ?? null)),
                'name_bn' => $data['guardian_name_bn'] ?? ($data['mother_name_bn'] ?? null),
                'phone' => $explicitPhone ?: ($data['mother_phone'] ?? ($data['mother_alt_phone'] ?? null)),
                'relationship' => $data['guardian_relationship'] ?? 'mother',
                'occupation' => $data['mother_occupation'] ?? null,
                'nid_number' => $data['mother_nid'] ?? null,
                'address' => $fallbackAddress,
            ];
        }

        if ($primaryChoice === 'other' && $explicitName && $explicitPhone) {
            return [
                'name' => $explicitName,
                'name_bn' => $data['guardian_name_bn'] ?? null,
                'phone' => $explicitPhone,
                'relationship' => $data['guardian_relationship'] ?? 'guardian',
                'occupation' => null,
                'nid_number' => null,
                'address' => $fallbackAddress,
            ];
        }

        return [
            'name' => $explicitName ?: ($data['father_name'] ?? ($data['father_name_bn'] ?? ($data['mother_name'] ?? ($data['mother_name_bn'] ?? null)))),
            'name_bn' => $data['guardian_name_bn'] ?? ($data['father_name_bn'] ?? ($data['mother_name_bn'] ?? null)),
            'phone' => $explicitPhone ?: ($data['father_phone'] ?? ($data['father_alt_phone'] ?? ($data['mother_phone'] ?? null))),
            'relationship' => $data['guardian_relationship'] ?? 'father',
            'occupation' => $data['father_occupation'] ?? null,
            'nid_number' => $data['father_nid'] ?? null,
            'address' => $fallbackAddress,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncActiveEnrollmentOnUpdate(Student $student, array $data, User $actor): void
    {
        $classId = (int) $data['school_class_id'];
        $schoolClass = SchoolClass::query()->findOrFail($classId);
        if (! $schoolClass->is_active) {
            throw new DomainException(__('Cannot enroll into an inactive class.'), 'INACTIVE_CLASS', 422);
        }

        $sectionId = isset($data['section_id']) && $data['section_id'] !== '' ? (int) $data['section_id'] : null;
        if ($sectionId !== null) {
            $validSection = Section::query()
                ->whereKey($sectionId)
                ->where('school_class_id', $classId)
                ->where('is_active', true)
                ->exists();
            if (! $validSection) {
                throw new DomainException(__('Invalid or inactive section for selected class.'), 'INVALID_SECTION', 422);
            }
        }

        $activeEnrollment = $student->activeEnrollment()->first();
        $sessionId = isset($data['academic_session_id']) && $data['academic_session_id'] !== ''
            ? (int) $data['academic_session_id']
            : ($activeEnrollment?->academic_session_id ?? AcademicSession::query()->where('is_current', true)->value('id'));

        if (! $sessionId) {
            return;
        }

        if ($activeEnrollment && $activeEnrollment->academic_session_id === $sessionId) {
            $classOrSectionChanged = $activeEnrollment->school_class_id !== $classId || $activeEnrollment->section_id !== $sectionId;
            $classRoll = isset($data['class_roll']) && $data['class_roll'] !== ''
                ? (int) $data['class_roll']
                : ($classOrSectionChanged
                    ? $this->identifierGenerator->nextClassRoll($sessionId, $classId, $sectionId)
                    : $activeEnrollment->class_roll);

            if ($classRoll !== null) {
                $rollTaken = Enrollment::query()
                    ->whereKeyNot($activeEnrollment->id)
                    ->where('academic_session_id', $sessionId)
                    ->where('school_class_id', $classId)
                    ->when($sectionId === null, fn ($q) => $q->whereNull('section_id'), fn ($q) => $q->where('section_id', $sectionId))
                    ->where('class_roll', $classRoll)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->exists();

                if ($rollTaken) {
                    throw new DomainException(__('Class roll is already taken in this session/class/section.'), 'DUPLICATE_CLASS_ROLL', 422);
                }
            }

            $activeEnrollment->update([
                'school_class_id' => $classId,
                'section_id' => $sectionId,
                'class_roll' => $classRoll,
            ]);

            return;
        }

        if (! $activeEnrollment) {
            $this->enroll($student, [
                'academic_session_id' => $sessionId,
                'school_class_id' => $classId,
                'section_id' => $sectionId,
                'class_roll' => $data['class_roll'] ?? null,
            ], $actor);
        }
    }
}
