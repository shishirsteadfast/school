<?php

namespace App\Domains\Promotion\Services;

use App\Domains\Admission\Services\IdentifierGeneratorService;
use App\Domains\Audit\Services\AuditLogger;
use App\Exceptions\DomainException;
use App\Models\AcademicSession;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamStudentResult;
use App\Models\PromotionBatch;
use App\Models\PromotionRecord;
use App\Models\PromotionRule;
use App\Models\SchoolClass;
use App\Models\StudentStatusHistory;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PromotionService
{
    public function __construct(
        private readonly IdentifierGeneratorService $identifierGenerator,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRule(array $data, User $actor): PromotionRule
    {
        if (empty($data['is_graduation']) && empty($data['destination_class_id'])) {
            throw new DomainException(__('Destination class is required unless rule is marked as graduation/completion.'), 'MISSING_DESTINATION_CLASS', 422);
        }

        $rule = PromotionRule::create([
            'name' => $data['name'],
            'name_bn' => $data['name_bn'] ?? null,
            'source_session_id' => $data['source_session_id'] ?? null,
            'destination_session_id' => $data['destination_session_id'] ?? null,
            'source_class_id' => $data['source_class_id'],
            'destination_class_id' => ($data['is_graduation'] ?? false) ? null : ($data['destination_class_id'] ?? null),
            'is_graduation' => (bool) ($data['is_graduation'] ?? false),
            'minimum_gpa' => $data['minimum_gpa'] ?? null,
            'minimum_percentage' => $data['minimum_percentage'] ?? null,
            'max_failed_subjects' => (int) ($data['max_failed_subjects'] ?? 0),
            'require_all_compulsory_pass' => (bool) ($data['require_all_compulsory_pass'] ?? true),
            'allow_conditional_promotion' => (bool) ($data['allow_conditional_promotion'] ?? false),
            'repeat_on_fail' => (bool) ($data['repeat_on_fail'] ?? true),
            'require_approved_final_result' => (bool) ($data['require_approved_final_result'] ?? true),
            'roll_generation_policy' => $data['roll_generation_policy'] ?? 'merit_order',
            'version' => (int) ($data['version'] ?? 1),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        $this->auditLogger->log('promotion_rule.created', $actor, $rule, newValues: $rule->toArray());

        return $rule->load(['sourceClass', 'destinationClass']);
    }

    /**
     * Evaluate promotion eligibility for all active enrollments in source class/session (SRS §13.2).
     *
     * @return array<string, mixed>
     */
    public function preview(
        PromotionRule $rule,
        int $sourceSessionId,
        ?int $destinationSessionId,
        ?int $examId = null
    ): array {
        if (! $rule->is_active) {
            throw new DomainException(__('Inactive promotion rules cannot be executed.'), 'INACTIVE_PROMOTION_RULE', 422);
        }

        if (! $rule->is_graduation && (! $destinationSessionId || $destinationSessionId === $sourceSessionId)) {
            throw new DomainException(__('A distinct destination academic session is required for class promotion.'), 'INVALID_DESTINATION_SESSION', 422);
        }

        $exam = $this->resolveAndValidateExam($rule, $sourceSessionId, $examId);

        $enrollments = Enrollment::query()
            ->with(['student', 'section'])
            ->where('academic_session_id', $sourceSessionId)
            ->where('school_class_id', $rule->source_class_id)
            ->where('status', 'active')
            ->orderBy('class_roll')
            ->get();

        $resultsByStudent = $exam
            ? ExamStudentResult::query()->where('exam_id', $exam->id)->get()->keyBy('student_id')
            : collect();

        $items = $enrollments->map(function (Enrollment $enrollment) use ($rule, $resultsByStudent): array {
            /** @var ExamStudentResult|null $res */
            $res = $resultsByStudent->get($enrollment->student_id);
            $evaluation = $this->evaluateEligibility($rule, $res);

            return [
                'student_id' => $enrollment->student_id,
                'student_id_code' => $enrollment->student->student_id_code,
                'student_name' => $enrollment->student->name_bn ?: $enrollment->student->name,
                'enrollment_id' => $enrollment->id,
                'current_class_roll' => $enrollment->class_roll,
                'section_id' => $enrollment->section_id,
                'gpa' => $res?->gpa,
                'percentage' => $res?->percentage,
                'failed_subject_count' => $res?->failed_subject_count,
                'merit_position' => $res?->merit_position,
                'result_status' => $res?->result_status ?? 'no_result',
                'eligible' => $evaluation['eligible'],
                'recommended_decision' => $evaluation['decision'],
                'reasons' => $evaluation['reasons'],
            ];
        })->values();

        return [
            'rule' => $rule->load(['sourceClass', 'destinationClass']),
            'exam' => $exam,
            'source_session_id' => $sourceSessionId,
            'destination_session_id' => $destinationSessionId,
            'items' => $items,
        ];
    }

    /**
     * Execute promotion inside a DB transaction preserving all historical IDs & records (SRS §13.2).
     *
     * @param  array<string, mixed>  $options
     */
    public function execute(PromotionRule $rule, array $options, User $actor): PromotionBatch
    {
        $sourceSessionId = (int) $options['source_session_id'];
        $destinationSessionId = isset($options['destination_session_id']) ? (int) $options['destination_session_id'] : null;
        $examId = isset($options['exam_id']) ? (int) $options['exam_id'] : null;
        $overrides = collect($options['overrides'] ?? [])->keyBy('student_id');
        $targetSectionId = isset($options['destination_section_id']) ? (int) $options['destination_section_id'] : null;

        $preview = $this->preview($rule, $sourceSessionId, $destinationSessionId, $examId);
        /** @var Collection<int, array<string, mixed>> $items */
        $items = collect($preview['items']);

        if ($items->isEmpty()) {
            throw new DomainException(__('No active students found in source session/class to promote.'), 'NO_STUDENTS_TO_PROMOTE', 422);
        }

        if (! $rule->is_graduation && $rule->destination_class_id) {
            $destClass = SchoolClass::query()->findOrFail($rule->destination_class_id);
            if (! $destClass->is_active) {
                throw new DomainException(__('Destination class is inactive.'), 'INACTIVE_DESTINATION_CLASS', 422);
            }
            AcademicSession::query()->findOrFail($destinationSessionId);
        }

        // Order deterministically for class roll assignment
        $orderedItems = match ($rule->roll_generation_policy) {
            'merit_order' => $items->sortBy(fn (array $i) => [$i['merit_position'] ?? PHP_INT_MAX, $i['current_class_roll'] ?? PHP_INT_MAX, $i['student_id']])->values(),
            default => $items->sortBy(fn (array $i) => [$i['current_class_roll'] ?? PHP_INT_MAX, $i['student_id']])->values(),
        };

        return DB::transaction(function () use ($rule, $preview, $orderedItems, $overrides, $sourceSessionId, $destinationSessionId, $targetSectionId, $options, $actor) {
            $batch = PromotionBatch::create([
                'promotion_rule_id' => $rule->id,
                'source_session_id' => $sourceSessionId,
                'destination_session_id' => $rule->is_graduation ? null : $destinationSessionId,
                'source_class_id' => $rule->source_class_id,
                'destination_class_id' => $rule->destination_class_id,
                'exam_id' => $preview['exam']?->id,
                'rule_snapshot' => $rule->toArray(),
                'executed_by' => $actor->id,
                'executed_at' => now(),
                'notes' => $options['notes'] ?? null,
            ]);

            foreach ($orderedItems as $item) {
                $studentId = (int) $item['student_id'];
                /** @var Enrollment $fromEnrollment */
                $fromEnrollment = Enrollment::query()->whereKey($item['enrollment_id'])->lockForUpdate()->firstOrFail();

                if ($fromEnrollment->status !== 'active') {
                    continue;
                }

                $override = $overrides->get($studentId);
                $isManualOverride = $override !== null;
                $decision = $isManualOverride ? (string) $override['decision'] : (string) $item['recommended_decision'];
                $overrideReason = $isManualOverride ? trim((string) ($override['reason'] ?? '')) : null;

                if ($isManualOverride && $overrideReason === '') {
                    throw new DomainException(
                        __('Manual promotion override requires a reason for student :code.', ['code' => $item['student_id_code']]),
                        'OVERRIDE_REASON_REQUIRED',
                        422
                    );
                }

                $toEnrollment = null;

                if ($decision === 'graduated') {
                    $fromEnrollment->update(['status' => 'graduated']);
                    $student = $fromEnrollment->student;
                    $fromStatus = $student->status;
                    $student->update(['status' => 'graduated']);

                    StudentStatusHistory::create([
                        'student_id' => $student->id,
                        'from_status' => $fromStatus,
                        'to_status' => 'graduated',
                        'reason' => "Graduated via promotion batch #{$batch->id}",
                        'changed_by' => $actor->id,
                        'created_at' => now(),
                    ]);
                } elseif (in_array($decision, ['promoted', 'conditional', 'manual_exception'], true)) {
                    if ($rule->is_graduation || ! $rule->destination_class_id) {
                        throw new DomainException(__('Graduation rule cannot promote to a destination class.'), 'INVALID_DECISION', 422);
                    }

                    $fromEnrollment->update(['status' => 'promoted']);
                    $nextSectionId = $targetSectionId;

                    if ($rule->roll_generation_policy === 'previous_roll' && $item['current_class_roll']) {
                        $candidateRoll = (int) $item['current_class_roll'];
                        $rollExists = Enrollment::query()
                            ->where('academic_session_id', $destinationSessionId)
                            ->where('school_class_id', $rule->destination_class_id)
                            ->when($nextSectionId === null, fn ($q) => $q->whereNull('section_id'), fn ($q) => $q->where('section_id', $nextSectionId))
                            ->where('class_roll', $candidateRoll)
                            ->where('status', 'active')
                            ->exists();

                        $nextRoll = $rollExists
                            ? $this->identifierGenerator->nextClassRoll($destinationSessionId, $rule->destination_class_id, $nextSectionId)
                            : $candidateRoll;
                    } else {
                        $nextRoll = $this->identifierGenerator->nextClassRoll($destinationSessionId, $rule->destination_class_id, $nextSectionId);
                    }

                    $toEnrollment = Enrollment::create([
                        'student_id' => $studentId,
                        'academic_session_id' => $destinationSessionId,
                        'school_class_id' => $rule->destination_class_id,
                        'section_id' => $nextSectionId,
                        'class_roll' => $nextRoll,
                        'status' => 'active',
                        'enrollment_date' => now()->toDateString(),
                        'source_type' => 'promotion',
                        'source_enrollment_id' => $fromEnrollment->id,
                        'remarks' => $isManualOverride ? $overrideReason : null,
                        'created_by' => $actor->id,
                    ]);
                } elseif ($decision === 'repeated') {
                    $fromEnrollment->update(['status' => 'repeated']);

                    if ($rule->repeat_on_fail && $destinationSessionId) {
                        $repeatRoll = $this->identifierGenerator->nextClassRoll($destinationSessionId, $rule->source_class_id, $fromEnrollment->section_id);
                        $toEnrollment = Enrollment::create([
                            'student_id' => $studentId,
                            'academic_session_id' => $destinationSessionId,
                            'school_class_id' => $rule->source_class_id,
                            'section_id' => $fromEnrollment->section_id,
                            'class_roll' => $repeatRoll,
                            'status' => 'active',
                            'enrollment_date' => now()->toDateString(),
                            'source_type' => 'promotion',
                            'source_enrollment_id' => $fromEnrollment->id,
                            'remarks' => 'Repeated in same class',
                            'created_by' => $actor->id,
                        ]);
                    }
                }

                PromotionRecord::create([
                    'promotion_batch_id' => $batch->id,
                    'student_id' => $studentId,
                    'from_enrollment_id' => $fromEnrollment->id,
                    'to_enrollment_id' => $toEnrollment?->id,
                    'decision' => $decision,
                    'is_manual_override' => $isManualOverride,
                    'override_reason' => $isManualOverride ? $overrideReason : null,
                    'eligibility_snapshot' => $item,
                ]);
            }

            $this->auditLogger->log(
                event: 'promotion.executed',
                actor: $actor,
                auditable: $batch,
                newValues: [
                    'source_class_id' => $rule->source_class_id,
                    'destination_class_id' => $rule->destination_class_id,
                    'record_count' => $batch->records()->count(),
                ],
            );

            return $batch->load(['rule', 'records.student', 'records.toEnrollment']);
        });
    }

    private function resolveAndValidateExam(PromotionRule $rule, int $sourceSessionId, ?int $examId): ?Exam
    {
        $exam = $examId
            ? Exam::query()->findOrFail($examId)
            : Exam::query()
                ->where('academic_session_id', $sourceSessionId)
                ->where('school_class_id', $rule->source_class_id)
                ->whereHas('examType', fn ($q) => $q->where('is_final_exam', true))
                ->latest('id')
                ->first();

        if ($exam && ((int) $exam->academic_session_id !== $sourceSessionId || (int) $exam->school_class_id !== (int) $rule->source_class_id)) {
            throw new DomainException(__('Selected exam does not match the source session and class.'), 'EXAM_RULE_MISMATCH', 422);
        }

        if ($rule->require_approved_final_result) {
            if (! $exam) {
                throw new DomainException(__('A final exam result is required before running promotion.'), 'FINAL_EXAM_REQUIRED', 422);
            }
            if (! in_array($exam->status, ['approved', 'published'], true)) {
                throw new DomainException(__('Final exam results must be approved before promotion execution.'), 'FINAL_EXAM_NOT_APPROVED', 422);
            }
        }

        return $exam;
    }

    /**
     * @return array{eligible: bool, decision: string, reasons: list<string>}
     */
    private function evaluateEligibility(PromotionRule $rule, ?ExamStudentResult $result): array
    {
        if (! $result) {
            return [
                'eligible' => false,
                'decision' => 'repeated',
                'reasons' => ['No final exam result found.'],
            ];
        }

        $reasons = [];

        if ($rule->require_all_compulsory_pass && $result->result_status !== 'passed') {
            $reasons[] = "Result status is {$result->result_status}.";
        }

        if ($result->failed_subject_count > $rule->max_failed_subjects) {
            $reasons[] = "Failed {$result->failed_subject_count} subject(s) (max allowed {$rule->max_failed_subjects}).";
        }

        if ($rule->minimum_gpa !== null && (float) $result->gpa < (float) $rule->minimum_gpa) {
            $reasons[] = "GPA {$result->gpa} is below minimum {$rule->minimum_gpa}.";
        }

        if ($rule->minimum_percentage !== null && (float) $result->percentage < (float) $rule->minimum_percentage) {
            $reasons[] = "Percentage {$result->percentage}% is below minimum {$rule->minimum_percentage}%.";
        }

        if ($reasons === []) {
            return [
                'eligible' => true,
                'decision' => $rule->is_graduation ? 'graduated' : 'promoted',
                'reasons' => [],
            ];
        }

        if ($rule->allow_conditional_promotion && ! $rule->is_graduation && $result->failed_subject_count <= ($rule->max_failed_subjects + 1)) {
            return [
                'eligible' => false,
                'decision' => 'conditional',
                'reasons' => $reasons,
            ];
        }

        return [
            'eligible' => false,
            'decision' => 'repeated',
            'reasons' => $reasons,
        ];
    }
}
