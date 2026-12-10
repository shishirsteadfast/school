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
    public function createStudent(array $data, User $actor): Student
    {
        return DB::transaction(function () use ($data, $actor) {
            $session = AcademicSession::query()->findOrFail($data['academic_session_id']);
            $schoolClass = SchoolClass::query()->findOrFail($data['school_class_id']);

            if (! $schoolClass->is_active) {
                throw new DomainException(__('Cannot enroll into an inactive class.'), 'INACTIVE_CLASS', 422);
            }

            $sectionId = isset($data['section_id']) ? (int) $data['section_id'] : null;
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

            $contactPhone = $data['phone'] ?? $data['guardian_phone'];
            $tempPass = Str::password(10, symbols: false);
            $user = $this->userService->createUser([
                'name' => $data['name'],
                'name_bn' => $data['name_bn'] ?? null,
                'phone' => $contactPhone,
                'email' => $data['email'] ?? null,
                'login_id' => $studentIdCode,
                'password' => $tempPass,
                'must_change_password' => true,
            ], ['Student'], $actor);

            $student = Student::create([
                'user_id' => $user->id,
                'student_id_code' => $studentIdCode,
                'admission_roll' => $admissionRoll,
                'name' => $data['name'],
                'name_bn' => $data['name_bn'] ?? null,
                'father_name' => $data['father_name'] ?? null,
                'mother_name' => $data['mother_name'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'birth_registration_no' => $data['birth_registration_no'] ?? null,
                'gender' => $data['gender'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'blood_group' => $data['blood_group'] ?? null,
                'admission_date' => $data['admission_date'] ?? now()->toDateString(),
                'status' => 'active',
                'restricted_notes' => $data['restricted_notes'] ?? null,
            ]);

            StudentStatusHistory::create([
                'student_id' => $student->id,
                'from_status' => null,
                'to_status' => 'active',
                'reason' => 'Direct student creation',
                'changed_by' => $actor->id,
                'created_at' => now(),
            ]);

            $classRoll = isset($data['class_roll'])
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
                'enrollment_date' => now()->toDateString(),
                'source_type' => 'manual',
                'created_by' => $actor->id,
            ]);

            if (! empty($data['guardian_phone']) && ! empty($data['guardian_name'])) {
                $this->linkGuardian($student, [
                    'name' => $data['guardian_name'],
                    'name_bn' => $data['guardian_name_bn'] ?? null,
                    'phone' => $data['guardian_phone'],
                    'email' => $data['guardian_email'] ?? null,
                    'relationship' => $data['guardian_relationship'] ?? 'father',
                    'is_primary' => true,
                    'is_verified' => true,
                ], $actor);
            }

            $this->auditLogger->log(
                event: 'student.created',
                actor: $actor,
                auditable: $student,
                newValues: ['student_id_code' => $student->student_id_code, 'name' => $student->name],
            );

            return $student->load(['guardians', 'activeEnrollment.schoolClass', 'activeEnrollment.section']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(Student $student, array $data, User $actor): Student
    {
        $old = $student->only(['name', 'name_bn', 'phone', 'email', 'address', 'date_of_birth', 'gender', 'blood_group']);

        $student->update([
            'name' => $data['name'] ?? $student->name,
            'name_bn' => array_key_exists('name_bn', $data) ? $data['name_bn'] : $student->name_bn,
            'date_of_birth' => array_key_exists('date_of_birth', $data) ? $data['date_of_birth'] : $student->date_of_birth,
            'gender' => array_key_exists('gender', $data) ? $data['gender'] : $student->gender,
            'phone' => array_key_exists('phone', $data) ? $data['phone'] : $student->phone,
            'email' => array_key_exists('email', $data) ? $data['email'] : $student->email,
            'address' => array_key_exists('address', $data) ? $data['address'] : $student->address,
            'blood_group' => array_key_exists('blood_group', $data) ? $data['blood_group'] : $student->blood_group,
            'restricted_notes' => array_key_exists('restricted_notes', $data) ? $data['restricted_notes'] : $student->restricted_notes,
        ]);

        $this->auditLogger->log(
            event: 'student.updated',
            actor: $actor,
            auditable: $student,
            oldValues: $old,
            newValues: $student->only(['name', 'name_bn', 'phone', 'email', 'address', 'date_of_birth', 'gender', 'blood_group']),
        );

        return $student->fresh(['guardians', 'activeEnrollment.schoolClass', 'activeEnrollment.section']);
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
                    $guardianUser = $this->userService->createUser([
                        'name' => $data['name'],
                        'name_bn' => $data['name_bn'] ?? null,
                        'phone' => $data['phone'],
                        'email' => $data['email'] ?? null,
                    ], ['Parent / Guardian'], $actor);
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
}
