<?php

namespace App\Domains\Exam\Services;

use App\Domains\Audit\Services\AuditLogger;
use App\Exceptions\DomainException;
use App\Models\Exam;
use App\Models\ExamMarkComponent;
use App\Models\ExamSubject;
use App\Models\ExamType;
use App\Models\GradingScale;
use App\Models\GradingScaleRange;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ExamConfigurationService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createExamType(array $data, ?User $actor = null): ExamType
    {
        $type = ExamType::create([
            'name' => $data['name'],
            'name_bn' => $data['name_bn'] ?? null,
            'code' => strtoupper(trim((string) $data['code'])),
            'description' => $data['description'] ?? null,
            'is_final_exam' => (bool) ($data['is_final_exam'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        if ($actor) {
            $this->auditLogger->log('exam_type.created', $actor, $type, newValues: $type->toArray());
        }

        return $type;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $ranges
     */
    public function createGradingScale(array $data, array $ranges, ?User $actor = null): GradingScale
    {
        return DB::transaction(function () use ($data, $ranges, $actor) {
            $isDefault = (bool) ($data['is_default'] ?? false);
            if ($isDefault) {
                GradingScale::query()->where('is_default', true)->update(['is_default' => false]);
            }

            $scale = GradingScale::create([
                'name' => $data['name'],
                'name_bn' => $data['name_bn'] ?? null,
                'max_gpa' => $data['max_gpa'] ?? 5.00,
                'is_default' => $isDefault,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            foreach ($ranges as $range) {
                GradingScaleRange::create([
                    'grading_scale_id' => $scale->id,
                    'letter_grade' => $range['letter_grade'],
                    'grade_point' => $range['grade_point'],
                    'min_percentage' => $range['min_percentage'],
                    'max_percentage' => $range['max_percentage'],
                    'is_passing' => (bool) ($range['is_passing'] ?? true),
                    'remarks' => $range['remarks'] ?? null,
                ]);
            }

            if ($actor) {
                $this->auditLogger->log('grading_scale.created', $actor, $scale, newValues: $scale->load('ranges')->toArray());
            }

            return $scale->load('ranges');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createExam(array $data, User $actor): Exam
    {
        $examType = ExamType::query()->findOrFail($data['exam_type_id']);
        if (! $examType->is_active) {
            throw new DomainException(__('Inactive exam type cannot be used.'), 'INACTIVE_EXAM_TYPE', 422);
        }

        $exam = Exam::create([
            'academic_session_id' => $data['academic_session_id'],
            'school_class_id' => $data['school_class_id'],
            'exam_type_id' => $examType->id,
            'grading_scale_id' => $data['grading_scale_id'] ?? GradingScale::query()->where('is_default', true)->value('id'),
            'name' => $data['name'],
            'name_bn' => $data['name_bn'] ?? null,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'pass_policy' => $data['pass_policy'] ?? 'component_and_total',
            'optional_subject_policy' => $data['optional_subject_policy'] ?? 'bonus_above_2',
            'absent_policy' => $data['absent_policy'] ?? 'treat_as_fail_preserve_absent',
            'rounding_mode' => $data['rounding_mode'] ?? 'half_up',
            'ranking_scope' => $data['ranking_scope'] ?? 'class',
            'ranking_metric' => $data['ranking_metric'] ?? 'gpa_then_total',
            'tie_handling' => $data['tie_handling'] ?? 'competition_rank',
            'allow_failed_in_merit' => (bool) ($data['allow_failed_in_merit'] ?? false),
            'public_lookup_enabled' => (bool) ($data['public_lookup_enabled'] ?? true),
            'status' => 'marks_entry',
            'created_by' => $actor->id,
        ]);

        $this->auditLogger->log('exam.created', $actor, $exam, newValues: $exam->toArray());

        return $exam->load(['academicSession', 'schoolClass', 'examType', 'gradingScale']);
    }

    /**
     * Configure a subject and its dynamic mark components for an exam (SRS §12.2).
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $components
     */
    public function configureExamSubject(Exam $exam, array $data, array $components, User $actor): ExamSubject
    {
        if ($exam->status === 'published') {
            throw new DomainException(__('Unpublish exam before modifying subject mark structure.'), 'EXAM_PUBLISHED', 422);
        }

        if ($components === []) {
            throw new DomainException(__('At least one mark component is required.'), 'EMPTY_COMPONENTS', 422);
        }

        Subject::query()->findOrFail($data['subject_id']);

        $componentSum = collect($components)->sum(fn (array $c) => (float) $c['max_marks'] * (float) ($c['weight'] ?? 1.0));
        $fullMarks = (float) $data['full_marks'];
        if (abs($componentSum - $fullMarks) > 0.05) {
            throw new DomainException(
                __('Weighted component maximum marks (:sum) must equal subject full marks (:full).', [
                    'sum' => $componentSum,
                    'full' => $fullMarks,
                ]),
                'COMPONENT_MARKS_MISMATCH',
                422
            );
        }

        return DB::transaction(function () use ($exam, $data, $components, $actor) {
            $examSubject = ExamSubject::query()->updateOrCreate(
                [
                    'exam_id' => $exam->id,
                    'subject_id' => (int) $data['subject_id'],
                ],
                [
                    'full_marks' => $data['full_marks'],
                    'pass_marks' => $data['pass_marks'],
                    'is_optional' => (bool) ($data['is_optional'] ?? false),
                    'include_in_total' => (bool) ($data['include_in_total'] ?? true),
                    'display_order' => (int) ($data['display_order'] ?? 1),
                ]
            );

            $examSubject->components()->delete();

            foreach (array_values($components) as $idx => $comp) {
                ExamMarkComponent::create([
                    'exam_subject_id' => $examSubject->id,
                    'name' => $comp['name'],
                    'name_bn' => $comp['name_bn'] ?? null,
                    'code' => strtoupper(trim((string) $comp['code'])),
                    'max_marks' => $comp['max_marks'],
                    'pass_marks' => $comp['pass_marks'] ?? null,
                    'weight' => $comp['weight'] ?? 1.0,
                    'sort_order' => $comp['sort_order'] ?? ($idx + 1),
                    'is_enabled' => (bool) ($comp['is_enabled'] ?? true),
                ]);
            }

            $this->auditLogger->log(
                event: 'exam_subject.configured',
                actor: $actor,
                auditable: $examSubject,
                newValues: ['subject_id' => $data['subject_id'], 'components' => $components],
            );

            return $examSubject->load(['subject', 'components']);
        });
    }
}
