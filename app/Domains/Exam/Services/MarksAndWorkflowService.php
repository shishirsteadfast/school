<?php

namespace App\Domains\Exam\Services;

use App\Domains\Audit\Services\AuditLogger;
use App\Exceptions\DomainException;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamMarkComponent;
use App\Models\ExamSubject;
use App\Models\StudentMark;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MarksAndWorkflowService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Enter or update marks for students on a given ExamSubject (SRS §12.5).
     *
     * @param  array<int, array{student_id: int, component_id: int, marks_obtained?: float|int|null, is_absent?: bool, remarks?: string|null}>  $entries
     * @return array<int, StudentMark>
     */
    public function enterMarks(ExamSubject $examSubject, array $entries, User $actor): array
    {
        $exam = $examSubject->exam;
        if (in_array($exam->status, ['approved', 'published'], true)) {
            throw new DomainException(__('Cannot modify marks after exam results are approved or published.'), 'EXAM_LOCKED', 422);
        }

        if ($examSubject->marks_status === 'verified') {
            throw new DomainException(__('Subject marks are already verified and locked.'), 'SUBJECT_MARKS_VERIFIED', 422);
        }

        $this->assertCanEnterSubjectMarks($exam, $examSubject, $actor);

        $components = $examSubject->components()->where('is_enabled', true)->get()->keyBy('id');

        return DB::transaction(function () use ($exam, $examSubject, $entries, $components, $actor): array {
            $saved = [];

            foreach ($entries as $entry) {
                $compId = (int) $entry['component_id'];
                /** @var ExamMarkComponent|null $component */
                $component = $components->get($compId);
                if (! $component) {
                    throw new DomainException(__('Invalid or disabled mark component :id.', ['id' => $compId]), 'INVALID_COMPONENT', 422);
                }

                $isAbsent = (bool) ($entry['is_absent'] ?? false);
                $marks = $isAbsent ? null : ($entry['marks_obtained'] ?? null);

                if (! $isAbsent && $marks === null) {
                    throw new DomainException(__('Marks are required unless student is marked absent.'), 'MISSING_MARKS', 422);
                }

                if ($marks !== null) {
                    if ((float) $marks < 0 || (float) $marks > (float) $component->max_marks) {
                        throw new DomainException(
                            __('Marks (:marks) exceed allowed range 0 to :max for :comp.', [
                                'marks' => $marks,
                                'max' => $component->max_marks,
                                'comp' => $component->name,
                            ]),
                            'MARKS_OUT_OF_RANGE',
                            422
                        );
                    }
                }

                $enrollment = Enrollment::query()
                    ->where('student_id', (int) $entry['student_id'])
                    ->where('academic_session_id', $exam->academic_session_id)
                    ->where('school_class_id', $exam->school_class_id)
                    ->first();

                if (! $enrollment) {
                    throw new DomainException(__('Student :id is not enrolled in this exam class.', ['id' => $entry['student_id']]), 'STUDENT_NOT_ENROLLED', 422);
                }

                $existing = StudentMark::query()
                    ->where('exam_mark_component_id', $component->id)
                    ->where('student_id', $enrollment->student_id)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'marks_obtained' => $marks,
                        'is_absent' => $isAbsent,
                        'remarks' => $entry['remarks'] ?? $existing->remarks,
                        'updated_by' => $actor->id,
                    ]);
                    $saved[] = $existing;
                } else {
                    $saved[] = StudentMark::create([
                        'exam_id' => $exam->id,
                        'exam_subject_id' => $examSubject->id,
                        'exam_mark_component_id' => $component->id,
                        'student_id' => $enrollment->student_id,
                        'enrollment_id' => $enrollment->id,
                        'marks_obtained' => $marks,
                        'is_absent' => $isAbsent,
                        'remarks' => $entry['remarks'] ?? null,
                        'entered_by' => $actor->id,
                        'updated_by' => $actor->id,
                    ]);
                }
            }

            $this->auditLogger->log(
                event: 'exam.marks_entered',
                actor: $actor,
                auditable: $examSubject,
                newValues: ['entries_count' => count($saved)],
            );

            return $saved;
        });
    }

    public function submitSubjectMarks(ExamSubject $examSubject, User $actor): ExamSubject
    {
        $this->assertCanEnterSubjectMarks($examSubject->exam, $examSubject, $actor);

        $examSubject->update([
            'marks_status' => 'submitted',
            'submitted_by' => $actor->id,
            'submitted_at' => now(),
        ]);

        $this->auditLogger->log('exam.marks_submitted', $actor, $examSubject);

        return $examSubject->fresh(['subject', 'components']);
    }

    public function verifySubjectMarks(ExamSubject $examSubject, User $actor): ExamSubject
    {
        $examSubject->update([
            'marks_status' => 'verified',
            'verified_by' => $actor->id,
            'verified_at' => now(),
        ]);

        $this->auditLogger->log('exam.marks_verified', $actor, $examSubject);

        return $examSubject->fresh(['subject', 'components']);
    }

    public function approveExam(Exam $exam, User $actor): Exam
    {
        if (! in_array($exam->status, ['calculated', 'unpublished'], true)) {
            throw new DomainException(__('Calculate exam results before approving.'), 'RESULTS_NOT_CALCULATED', 422);
        }

        $exam->update([
            'status' => 'approved',
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        $this->auditLogger->log('exam.approved', $actor, $exam);

        return $exam->fresh();
    }

    public function publishExam(Exam $exam, User $actor): Exam
    {
        if ($exam->status !== 'approved') {
            throw new DomainException(__('Exam results must be approved before publishing.'), 'EXAM_NOT_APPROVED', 422);
        }

        $exam->update([
            'status' => 'published',
            'published_by' => $actor->id,
            'published_at' => now(),
        ]);

        $this->auditLogger->log('exam.published', $actor, $exam);

        return $exam->fresh();
    }

    public function unpublishExam(Exam $exam, string $reason, User $actor): Exam
    {
        if ($exam->status !== 'published') {
            throw new DomainException(__('Exam is not currently published.'), 'EXAM_NOT_PUBLISHED', 422);
        }

        $exam->update([
            'status' => 'unpublished',
            'unpublished_by' => $actor->id,
            'unpublished_at' => now(),
            'unpublish_reason' => $reason,
        ]);

        $this->auditLogger->log('exam.unpublished', $actor, $exam, reason: $reason);

        return $exam->fresh();
    }

    private function assertCanEnterSubjectMarks(Exam $exam, ExamSubject $examSubject, User $actor): void
    {
        if ($actor->can('exams.manage') || $actor->can('marks.verify')) {
            return;
        }

        $assigned = TeacherAssignment::query()
            ->where('academic_session_id', $exam->academic_session_id)
            ->where('teacher_id', $actor->id)
            ->where('school_class_id', $exam->school_class_id)
            ->where('is_active', true)
            ->where(function ($q) use ($examSubject): void {
                $q->where('subject_id', $examSubject->subject_id)->orWhereNull('subject_id');
            })
            ->exists();

        if (! $assigned) {
            throw new DomainException(__('You are not assigned to enter marks for this class/subject.'), 'FORBIDDEN_TEACHER_SUBJECT', 403);
        }
    }
}
