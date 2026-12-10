<?php

namespace App\Domains\Exam\Services;

use App\Domains\Audit\Services\AuditLogger;
use App\Exceptions\DomainException;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamMarkComponent;
use App\Models\ExamStudentResult;
use App\Models\ExamSubject;
use App\Models\ExamSubjectResult;
use App\Models\GradingScale;
use App\Models\GradingScaleRange;
use App\Models\StudentMark;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ResultCalculationEngine
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Deterministically calculate and snapshot results & merit ranks for an exam (SRS §12.3, §12.6).
     *
     * @return Collection<int, ExamStudentResult>
     */
    public function calculateForExam(Exam $exam, User $actor): Collection
    {
        if ($exam->status === 'published') {
            throw new DomainException(__('Unpublish exam before recalculating results.'), 'EXAM_PUBLISHED', 422);
        }

        $scale = $exam->gradingScale
            ?? GradingScale::query()->with('ranges')->where('is_default', true)->first();

        if (! $scale || $scale->ranges->isEmpty()) {
            throw new DomainException(__('No grading scale with ranges is configured for this exam.'), 'MISSING_GRADING_SCALE', 422);
        }

        $examSubjects = $exam->subjects()->with(['subject', 'components' => fn ($q) => $q->where('is_enabled', true)])->get();
        if ($examSubjects->isEmpty()) {
            throw new DomainException(__('No subjects are configured for this exam.'), 'NO_EXAM_SUBJECTS', 422);
        }

        $enrollments = Enrollment::query()
            ->with('student')
            ->where('academic_session_id', $exam->academic_session_id)
            ->where('school_class_id', $exam->school_class_id)
            ->whereIn('status', ['active', 'promoted', 'repeated', 'graduated'])
            ->get();

        $allMarks = StudentMark::query()
            ->where('exam_id', $exam->id)
            ->get()
            ->groupBy('student_id');

        return DB::transaction(function () use ($exam, $scale, $examSubjects, $enrollments, $allMarks, $actor) {
            ExamStudentResult::query()->where('exam_id', $exam->id)->delete();

            $createdResults = collect();

            foreach ($enrollments as $enrollment) {
                $studentMarks = ($allMarks->get($enrollment->student_id) ?? collect())->keyBy('exam_mark_component_id');

                $subjectCalculations = [];
                $compulsoryGpSum = 0.0;
                $compulsoryCount = 0;
                $compulsoryFailed = 0;
                $optionalSubjectCalc = null;
                $totalObtained = 0.0;
                $totalFull = 0.0;
                $allAbsent = true;

                /** @var ExamSubject $examSubject */
                foreach ($examSubjects as $examSubject) {
                    $subCalc = $this->calculateSubject($exam, $examSubject, $studentMarks, $scale);
                    $subjectCalculations[] = $subCalc;

                    if (! $subCalc['is_absent']) {
                        $allAbsent = false;
                    }

                    if ($examSubject->include_in_total) {
                        $totalObtained += $subCalc['marks_obtained'];
                        $totalFull += $subCalc['full_marks'];
                    }

                    if ($examSubject->is_optional) {
                        $optionalSubjectCalc = $subCalc;
                    } else {
                        $compulsoryCount++;
                        $compulsoryGpSum += $subCalc['grade_point'];
                        if (! $subCalc['is_passed']) {
                            $compulsoryFailed++;
                        }
                    }
                }

                $gpaWithoutOptional = $compulsoryCount > 0 && $compulsoryFailed === 0
                    ? round($compulsoryGpSum / $compulsoryCount, 2)
                    : 0.00;

                $finalGpa = $gpaWithoutOptional;
                if ($compulsoryFailed === 0 && $optionalSubjectCalc !== null) {
                    if ($exam->optional_subject_policy === 'bonus_above_2' && $optionalSubjectCalc['is_passed'] && $optionalSubjectCalc['grade_point'] > 2.0) {
                        $bonus = $optionalSubjectCalc['grade_point'] - 2.0;
                        $finalGpa = min((float) $scale->max_gpa, round(($compulsoryGpSum + $bonus) / max(1, $compulsoryCount), 2));
                    }
                }

                $failedCount = $exam->optional_subject_policy === 'exclude_from_fail' || $exam->optional_subject_policy === 'bonus_above_2'
                    ? $compulsoryFailed
                    : ($compulsoryFailed + ($optionalSubjectCalc && ! $optionalSubjectCalc['is_passed'] ? 1 : 0));

                if ($failedCount > 0) {
                    $finalGpa = 0.00;
                }

                $resultStatus = $allAbsent && $exam->absent_policy !== 'treat_as_zero'
                    ? 'absent'
                    : ($failedCount > 0 ? 'failed' : 'passed');

                $overallPercentage = $totalFull > 0
                    ? $this->applyRounding(($totalObtained / $totalFull) * 100, $exam->rounding_mode)
                    : 0.0;

                $overallLetter = $resultStatus === 'passed'
                    ? $this->resolveLetterByGpa($finalGpa, $scale->ranges)
                    : 'F';

                $studentResult = ExamStudentResult::create([
                    'exam_id' => $exam->id,
                    'student_id' => $enrollment->student_id,
                    'enrollment_id' => $enrollment->id,
                    'exam_roll' => $enrollment->class_roll ? (string) $enrollment->class_roll : $enrollment->student->admission_roll,
                    'total_marks_obtained' => $this->applyRounding($totalObtained, $exam->rounding_mode),
                    'total_full_marks' => $totalFull,
                    'percentage' => min(100, $overallPercentage),
                    'gpa' => $finalGpa,
                    'gpa_without_optional' => $gpaWithoutOptional,
                    'letter_grade' => $overallLetter,
                    'result_status' => $resultStatus,
                    'failed_subject_count' => $failedCount,
                    'calculation_snapshot' => [
                        'grading_scale_id' => $scale->id,
                        'grading_scale_name' => $scale->name,
                        'pass_policy' => $exam->pass_policy,
                        'optional_subject_policy' => $exam->optional_subject_policy,
                        'absent_policy' => $exam->absent_policy,
                        'rounding_mode' => $exam->rounding_mode,
                        'ranking_metric' => $exam->ranking_metric,
                        'tie_handling' => $exam->tie_handling,
                    ],
                    'calculated_at' => now(),
                ]);

                foreach ($subjectCalculations as $subCalc) {
                    ExamSubjectResult::create([
                        'exam_student_result_id' => $studentResult->id,
                        'exam_subject_id' => $subCalc['exam_subject_id'],
                        'subject_id' => $subCalc['subject_id'],
                        'is_optional' => $subCalc['is_optional'],
                        'is_absent' => $subCalc['is_absent'],
                        'marks_obtained' => $subCalc['marks_obtained'],
                        'full_marks' => $subCalc['full_marks'],
                        'percentage' => $subCalc['percentage'],
                        'letter_grade' => $subCalc['letter_grade'],
                        'grade_point' => $subCalc['grade_point'],
                        'is_passed' => $subCalc['is_passed'],
                        'component_breakdown' => $subCalc['component_breakdown'],
                    ]);
                }

                $createdResults->push($studentResult->load('enrollment'));
            }

            $this->assignMeritPositions($exam, $createdResults);

            $exam->update(['status' => 'calculated']);

            $this->auditLogger->log(
                event: 'exam.results_calculated',
                actor: $actor,
                auditable: $exam,
                newValues: ['student_count' => $createdResults->count()],
            );

            return ExamStudentResult::query()
                ->with(['student', 'enrollment.section', 'subjectResults.subject'])
                ->where('exam_id', $exam->id)
                ->orderByRaw('merit_position IS NULL, merit_position ASC')
                ->orderBy('id')
                ->get();
        });
    }

    /**
     * @param  Collection<int, StudentMark>  $studentMarks
     * @return array<string, mixed>
     */
    private function calculateSubject(Exam $exam, ExamSubject $examSubject, Collection $studentMarks, GradingScale $scale): array
    {
        $subjectSum = 0.0;
        $componentFailed = false;
        $anyAbsent = false;
        $allAbsent = true;
        $breakdown = [];

        /** @var ExamMarkComponent $component */
        foreach ($examSubject->components as $component) {
            /** @var StudentMark|null $markRow */
            $markRow = $studentMarks->get($component->id);
            $isAbsent = $markRow ? $markRow->is_absent : true;
            $raw = ($markRow && ! $isAbsent && $markRow->marks_obtained !== null) ? (float) $markRow->marks_obtained : 0.0;

            if ($isAbsent) {
                $anyAbsent = true;
            } else {
                $allAbsent = false;
            }

            $weighted = $raw * (float) $component->weight;
            $subjectSum += $weighted;

            $compPassed = true;
            if ($isAbsent && $exam->absent_policy !== 'treat_as_zero') {
                $compPassed = false;
            } elseif ($component->pass_marks !== null && $weighted < (float) $component->pass_marks) {
                $compPassed = false;
            }

            if ($exam->pass_policy === 'component_and_total' && ! $compPassed) {
                $componentFailed = true;
            }

            $breakdown[] = [
                'component_id' => $component->id,
                'code' => $component->code,
                'name' => $component->name,
                'raw_marks' => $isAbsent && $exam->absent_policy !== 'treat_as_zero' ? null : $raw,
                'weighted_marks' => $weighted,
                'max_marks' => (float) $component->max_marks,
                'pass_marks' => $component->pass_marks !== null ? (float) $component->pass_marks : null,
                'is_absent' => $isAbsent,
                'is_passed' => $compPassed,
            ];
        }

        $roundedMarks = $this->applyRounding($subjectSum, $exam->rounding_mode);
        $fullMarks = (float) $examSubject->full_marks;
        $percentage = $fullMarks > 0 ? min(100, $this->applyRounding(($roundedMarks / $fullMarks) * 100, $exam->rounding_mode)) : 0.0;

        $absentFailure = $anyAbsent && $exam->absent_policy !== 'treat_as_zero';
        $totalPassed = $roundedMarks >= (float) $examSubject->pass_marks;
        $isPassed = ! $absentFailure && ! $componentFailed && $totalPassed;

        if (! $isPassed) {
            $letter = 'F';
            $gp = 0.00;
        } else {
            $matchedRange = $this->resolveRangeByPercentage($percentage, $scale->ranges);
            $letter = $matchedRange->letter_grade;
            $gp = (float) $matchedRange->grade_point;
            if (! $matchedRange->is_passing) {
                $isPassed = false;
                $gp = 0.00;
                $letter = 'F';
            }
        }

        return [
            'exam_subject_id' => $examSubject->id,
            'subject_id' => $examSubject->subject_id,
            'is_optional' => $examSubject->is_optional,
            'is_absent' => $allAbsent,
            'marks_obtained' => $roundedMarks,
            'full_marks' => $fullMarks,
            'percentage' => $percentage,
            'letter_grade' => $letter,
            'grade_point' => $gp,
            'is_passed' => $isPassed,
            'component_breakdown' => $breakdown,
        ];
    }

    /**
     * @param  Collection<int, ExamStudentResult>  $results
     */
    private function assignMeritPositions(Exam $exam, Collection $results): void
    {
        $eligible = $results->filter(fn (ExamStudentResult $r) => $exam->allow_failed_in_merit || $r->result_status === 'passed');

        $this->rankCollection($eligible, $exam, 'merit_position');

        $bySection = $eligible->groupBy(fn (ExamStudentResult $r) => $r->enrollment?->section_id ?? 0);
        foreach ($bySection as $sectionResults) {
            $this->rankCollection($sectionResults, $exam, 'section_merit_position');
        }
    }

    /**
     * @param  Collection<int, ExamStudentResult>  $group
     */
    private function rankCollection(Collection $group, Exam $exam, string $field): void
    {
        $sorted = $group->sort(function (ExamStudentResult $a, ExamStudentResult $b) use ($exam): int {
            $primaryA = $exam->ranking_metric === 'total_marks_then_gpa' ? (float) $a->total_marks_obtained : (float) $a->gpa;
            $primaryB = $exam->ranking_metric === 'total_marks_then_gpa' ? (float) $b->total_marks_obtained : (float) $b->gpa;
            if ($primaryA !== $primaryB) {
                return $primaryB <=> $primaryA;
            }

            $secondaryA = $exam->ranking_metric === 'total_marks_then_gpa' ? (float) $a->gpa : (float) $a->total_marks_obtained;
            $secondaryB = $exam->ranking_metric === 'total_marks_then_gpa' ? (float) $b->gpa : (float) $b->total_marks_obtained;
            if ($secondaryA !== $secondaryB) {
                return $secondaryB <=> $secondaryA;
            }

            if ($exam->tie_handling === 'roll_tiebreak') {
                return ((int) ($a->exam_roll ?? PHP_INT_MAX)) <=> ((int) ($b->exam_roll ?? PHP_INT_MAX));
            }

            return $a->student_id <=> $b->student_id;
        })->values();

        $rank = 0;
        $denseRank = 0;
        $prevKey = null;

        foreach ($sorted as $index => $item) {
            $scoreKey = $exam->tie_handling === 'roll_tiebreak'
                ? "{$index}"
                : sprintf('%.2f:%.2f', (float) $item->gpa, (float) $item->total_marks_obtained);

            if ($prevKey !== $scoreKey) {
                $denseRank++;
                $rank = $exam->tie_handling === 'dense_rank' ? $denseRank : ($index + 1);
                $prevKey = $scoreKey;
            }

            $item->update([$field => $rank]);
        }
    }

    /**
     * @param  Collection<int, GradingScaleRange>  $ranges
     */
    private function resolveRangeByPercentage(float $percentage, Collection $ranges): GradingScaleRange
    {
        foreach ($ranges->sortByDesc('min_percentage') as $range) {
            if ($percentage >= (float) $range->min_percentage && $percentage <= (float) $range->max_percentage) {
                return $range;
            }
        }

        return $ranges->sortBy('min_percentage')->first();
    }

    /**
     * @param  Collection<int, GradingScaleRange>  $ranges
     */
    private function resolveLetterByGpa(float $gpa, Collection $ranges): string
    {
        foreach ($ranges->sortByDesc('grade_point') as $range) {
            if ($range->is_passing && $gpa >= (float) $range->grade_point) {
                return $range->letter_grade;
            }
        }

        return 'F';
    }

    private function applyRounding(float $value, string $mode): float
    {
        return match ($mode) {
            'ceil' => ceil($value),
            'floor' => floor($value),
            'none' => round($value, 2),
            default => round($value, 2, PHP_ROUND_HALF_UP),
        };
    }
}
