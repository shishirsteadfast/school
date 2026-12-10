<?php

namespace App\Domains\Academic\Services;

use App\Domains\Audit\Services\AuditLogger;
use App\Exceptions\DomainException;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AcademicConfigurationService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createClass(array $data, User $actor): SchoolClass
    {
        return DB::transaction(function () use ($data, $actor) {
            $sequence = $data['sequence'] ?? ((int) SchoolClass::query()->max('sequence') + 1);

            $schoolClass = SchoolClass::create([
                'name' => $data['name'],
                'name_bn' => $data['name_bn'] ?? null,
                'code' => strtoupper(trim((string) $data['code'])),
                'sequence' => $sequence,
                'level_category' => $data['level_category'] ?? null,
                'description' => $data['description'] ?? null,
                'capacity' => $data['capacity'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            $this->auditLogger->log(
                event: 'school_class.created',
                actor: $actor,
                auditable: $schoolClass,
                newValues: $schoolClass->toArray(),
            );

            return $schoolClass;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateClass(SchoolClass $schoolClass, array $data, User $actor): SchoolClass
    {
        return DB::transaction(function () use ($schoolClass, $data, $actor) {
            $oldValues = $schoolClass->toArray();

            $schoolClass->update([
                'name' => $data['name'] ?? $schoolClass->name,
                'name_bn' => array_key_exists('name_bn', $data) ? $data['name_bn'] : $schoolClass->name_bn,
                'code' => isset($data['code']) ? strtoupper(trim((string) $data['code'])) : $schoolClass->code,
                'sequence' => $data['sequence'] ?? $schoolClass->sequence,
                'level_category' => array_key_exists('level_category', $data) ? $data['level_category'] : $schoolClass->level_category,
                'description' => array_key_exists('description', $data) ? $data['description'] : $schoolClass->description,
                'capacity' => array_key_exists('capacity', $data) ? $data['capacity'] : $schoolClass->capacity,
                'is_active' => $data['is_active'] ?? $schoolClass->is_active,
            ]);

            $this->auditLogger->log(
                event: 'school_class.updated',
                actor: $actor,
                auditable: $schoolClass,
                oldValues: $oldValues,
                newValues: $schoolClass->fresh()?->toArray(),
            );

            return $schoolClass->fresh();
        });
    }

    /**
     * @param  list<int>  $orderedClassIds
     */
    public function reorderClasses(array $orderedClassIds, User $actor): void
    {
        DB::transaction(function () use ($orderedClassIds, $actor): void {
            foreach (array_values($orderedClassIds) as $index => $classId) {
                SchoolClass::query()
                    ->whereKey($classId)
                    ->update(['sequence' => $index + 1]);
            }

            $this->auditLogger->log(
                event: 'school_class.reordered',
                actor: $actor,
                newValues: ['ordered_ids' => $orderedClassIds],
            );
        });
    }

    public function setClassActive(SchoolClass $schoolClass, bool $isActive, User $actor): SchoolClass
    {
        $old = $schoolClass->is_active;
        $schoolClass->update(['is_active' => $isActive]);

        $this->auditLogger->log(
            event: $isActive ? 'school_class.activated' : 'school_class.deactivated',
            actor: $actor,
            auditable: $schoolClass,
            oldValues: ['is_active' => $old],
            newValues: ['is_active' => $isActive],
        );

        return $schoolClass->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSection(array $data, User $actor): Section
    {
        $code = strtoupper(trim((string) $data['code']));
        $sessionId = $data['academic_session_id'] ?? null;

        $exists = Section::query()
            ->where('school_class_id', $data['school_class_id'])
            ->where('code', $code)
            ->when(
                $sessionId === null,
                fn ($q) => $q->whereNull('academic_session_id'),
                fn ($q) => $q->where('academic_session_id', $sessionId),
            )
            ->exists();

        if ($exists) {
            throw new DomainException(
                __('Section code already exists for this class/session.'),
                'DUPLICATE_SECTION_CODE',
                422,
                ['code' => [__('Section code already exists for this class/session.')]]
            );
        }

        return DB::transaction(function () use ($data, $code, $sessionId, $actor) {
            $section = Section::create([
                'school_class_id' => $data['school_class_id'],
                'academic_session_id' => $sessionId,
                'name' => $data['name'],
                'name_bn' => $data['name_bn'] ?? null,
                'code' => $code,
                'capacity' => $data['capacity'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            $this->auditLogger->log(
                event: 'section.created',
                actor: $actor,
                auditable: $section,
                newValues: $section->toArray(),
            );

            return $section->load(['schoolClass', 'academicSession']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSection(Section $section, array $data, User $actor): Section
    {
        $code = isset($data['code']) ? strtoupper(trim((string) $data['code'])) : $section->code;
        $sessionId = array_key_exists('academic_session_id', $data)
            ? $data['academic_session_id']
            : $section->academic_session_id;
        $classId = $data['school_class_id'] ?? $section->school_class_id;

        $exists = Section::query()
            ->where('id', '!=', $section->id)
            ->where('school_class_id', $classId)
            ->where('code', $code)
            ->when(
                $sessionId === null,
                fn ($q) => $q->whereNull('academic_session_id'),
                fn ($q) => $q->where('academic_session_id', $sessionId),
            )
            ->exists();

        if ($exists) {
            throw new DomainException(
                __('Section code already exists for this class/session.'),
                'DUPLICATE_SECTION_CODE',
                422,
                ['code' => [__('Section code already exists for this class/session.')]]
            );
        }

        $oldValues = $section->toArray();

        $section->update([
            'school_class_id' => $classId,
            'academic_session_id' => $sessionId,
            'name' => $data['name'] ?? $section->name,
            'name_bn' => array_key_exists('name_bn', $data) ? $data['name_bn'] : $section->name_bn,
            'code' => $code,
            'capacity' => array_key_exists('capacity', $data) ? $data['capacity'] : $section->capacity,
            'is_active' => $data['is_active'] ?? $section->is_active,
        ]);

        $this->auditLogger->log(
            event: 'section.updated',
            actor: $actor,
            auditable: $section,
            oldValues: $oldValues,
            newValues: $section->fresh()?->toArray(),
        );

        return $section->fresh(['schoolClass', 'academicSession']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSubject(array $data, User $actor): Subject
    {
        $subject = Subject::create([
            'name' => $data['name'],
            'name_bn' => $data['name_bn'] ?? null,
            'code' => strtoupper(trim((string) $data['code'])),
            'category' => $data['category'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);

        $this->auditLogger->log(
            event: 'subject.created',
            actor: $actor,
            auditable: $subject,
            newValues: $subject->toArray(),
        );

        return $subject;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSubject(Subject $subject, array $data, User $actor): Subject
    {
        $old = $subject->toArray();

        $subject->update([
            'name' => $data['name'] ?? $subject->name,
            'name_bn' => array_key_exists('name_bn', $data) ? $data['name_bn'] : $subject->name_bn,
            'code' => isset($data['code']) ? strtoupper(trim((string) $data['code'])) : $subject->code,
            'category' => array_key_exists('category', $data) ? $data['category'] : $subject->category,
            'description' => array_key_exists('description', $data) ? $data['description'] : $subject->description,
            'is_active' => $data['is_active'] ?? $subject->is_active,
        ]);

        $this->auditLogger->log(
            event: 'subject.updated',
            actor: $actor,
            auditable: $subject,
            oldValues: $old,
            newValues: $subject->fresh()?->toArray(),
        );

        return $subject->fresh();
    }

    /**
     * Assign or update a subject on a class for a specific academic session.
     *
     * @param  array<string, mixed>  $data
     */
    public function assignSubjectToClass(array $data, User $actor): ClassSubject
    {
        $subject = Subject::query()->findOrFail($data['subject_id']);
        $schoolClass = SchoolClass::query()->findOrFail($data['school_class_id']);

        if (! $subject->is_active || ! $schoolClass->is_active) {
            throw new DomainException(
                __('Inactive classes or subjects cannot be newly assigned.'),
                'INACTIVE_ASSIGNMENT_TARGET',
                422
            );
        }

        $record = ClassSubject::query()->updateOrCreate(
            [
                'academic_session_id' => $data['academic_session_id'],
                'school_class_id' => $schoolClass->id,
                'subject_id' => $subject->id,
            ],
            [
                'is_optional' => (bool) ($data['is_optional'] ?? false),
                'default_full_marks' => $data['default_full_marks'] ?? null,
                'default_pass_marks' => $data['default_pass_marks'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]
        );

        $this->auditLogger->log(
            event: 'class_subject.assigned',
            actor: $actor,
            auditable: $record,
            newValues: $record->toArray(),
        );

        return $record->load(['academicSession', 'schoolClass', 'subject']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function upsertTeacherProfile(User $teacher, array $data, User $actor): TeacherProfile
    {
        $profile = TeacherProfile::query()->updateOrCreate(
            ['user_id' => $teacher->id],
            [
                'employee_code' => $data['employee_code'] ?? null,
                'designation' => $data['designation'],
                'designation_bn' => $data['designation_bn'] ?? null,
                'qualification' => $data['qualification'] ?? null,
                'specialization' => $data['specialization'] ?? null,
                'joining_date' => $data['joining_date'] ?? null,
                'bio' => $data['bio'] ?? null,
                'bio_bn' => $data['bio_bn'] ?? null,
                'show_on_public_directory' => (bool) ($data['show_on_public_directory'] ?? true),
                'display_order' => (int) ($data['display_order'] ?? 0),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]
        );

        $this->auditLogger->log(
            event: 'teacher_profile.upserted',
            actor: $actor,
            auditable: $profile,
            newValues: $profile->toArray(),
        );

        return $profile->load('user');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function assignTeacher(array $data, User $actor): TeacherAssignment
    {
        $teacher = User::query()->findOrFail($data['teacher_id']);
        if (! $teacher->is_active) {
            throw new DomainException(__('Cannot assign an inactive teacher.'), 'INACTIVE_TEACHER', 422);
        }

        $sectionId = $data['section_id'] ?? null;
        $subjectId = $data['subject_id'] ?? null;

        if ($sectionId !== null) {
            $sectionBelongsToClass = Section::query()
                ->whereKey($sectionId)
                ->where('school_class_id', $data['school_class_id'])
                ->exists();

            if (! $sectionBelongsToClass) {
                throw new DomainException(__('Selected section does not belong to the selected class.'), 'INVALID_SECTION_CLASS', 422);
            }
        }

        $exists = TeacherAssignment::query()
            ->where('academic_session_id', $data['academic_session_id'])
            ->where('teacher_id', $teacher->id)
            ->where('school_class_id', $data['school_class_id'])
            ->when($sectionId === null, fn ($q) => $q->whereNull('section_id'), fn ($q) => $q->where('section_id', $sectionId))
            ->when($subjectId === null, fn ($q) => $q->whereNull('subject_id'), fn ($q) => $q->where('subject_id', $subjectId))
            ->exists();

        if ($exists) {
            throw new DomainException(__('This teacher assignment already exists.'), 'DUPLICATE_TEACHER_ASSIGNMENT', 422);
        }

        $assignment = TeacherAssignment::create([
            'academic_session_id' => $data['academic_session_id'],
            'teacher_id' => $teacher->id,
            'school_class_id' => $data['school_class_id'],
            'section_id' => $sectionId,
            'subject_id' => $subjectId,
            'is_class_teacher' => (bool) ($data['is_class_teacher'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        $this->auditLogger->log(
            event: 'teacher_assignment.created',
            actor: $actor,
            auditable: $assignment,
            newValues: $assignment->toArray(),
        );

        return $assignment->load(['academicSession', 'teacher', 'schoolClass', 'section', 'subject']);
    }
}
