<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Exam\Services\ExamConfigurationService;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamType;
use App\Models\GradingScale;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExamConfigurationController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ExamConfigurationService $examConfigService,
    ) {}

    public function examTypes(): JsonResponse
    {
        return $this->success(ExamType::query()->orderBy('name')->get());
    }

    public function storeExamType(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:32', Rule::unique('exam_types', 'code')],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_final_exam' => ['sometimes', 'boolean'],
        ]);

        return $this->success(
            $this->examConfigService->createExamType($validated, $request->user()),
            __('Exam type created.'),
            201
        );
    }

    public function gradingScales(): JsonResponse
    {
        return $this->success(GradingScale::query()->with('ranges')->orderByDesc('is_default')->get());
    }

    public function storeGradingScale(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'max_gpa' => ['required', 'numeric', 'min:1', 'max:10'],
            'is_default' => ['sometimes', 'boolean'],
            'ranges' => ['required', 'array', 'min:1'],
            'ranges.*.letter_grade' => ['required', 'string', 'max:16'],
            'ranges.*.grade_point' => ['required', 'numeric', 'min:0'],
            'ranges.*.min_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'ranges.*.max_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'ranges.*.is_passing' => ['required', 'boolean'],
            'ranges.*.remarks' => ['nullable', 'string', 'max:100'],
        ]);

        return $this->success(
            $this->examConfigService->createGradingScale($validated, $validated['ranges'], $request->user()),
            __('Grading scale created.'),
            201
        );
    }

    public function index(Request $request): JsonResponse
    {
        $canViewUnpublished = $request->user()->canAny([
            'exams.manage',
            'marks.enter',
            'marks.verify',
            'results.calculate',
            'results.approve',
            'results.publish',
            'reports.view',
        ]);

        $exams = Exam::query()
            ->with(['academicSession', 'schoolClass', 'examType', 'gradingScale', 'subjects.subject', 'subjects.components'])
            ->when(! $canViewUnpublished, fn ($q) => $q->where('status', 'published'))
            ->when($request->query('academic_session_id'), fn ($q, $id) => $q->where('academic_session_id', (int) $id))
            ->when($request->query('school_class_id'), fn ($q, $id) => $q->where('school_class_id', (int) $id))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', (string) $s))
            ->orderByDesc('id')
            ->get();

        return $this->success($exams);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'exam_type_id' => ['required', 'integer', 'exists:exam_types,id'],
            'grading_scale_id' => ['nullable', 'integer', 'exists:grading_scales,id'],
            'name' => ['required', 'string', 'max:150'],
            'name_bn' => ['nullable', 'string', 'max:150'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'pass_policy' => ['sometimes', Rule::in(['component_and_total', 'subject_total_only'])],
            'optional_subject_policy' => ['sometimes', Rule::in(['exclude_from_fail', 'bonus_above_2', 'ignore'])],
            'absent_policy' => ['sometimes', Rule::in(['treat_as_fail_preserve_absent', 'treat_as_zero'])],
            'rounding_mode' => ['sometimes', Rule::in(['half_up', 'ceil', 'floor', 'none'])],
            'ranking_scope' => ['sometimes', Rule::in(['class', 'section'])],
            'ranking_metric' => ['sometimes', Rule::in(['gpa_then_total', 'total_marks_then_gpa'])],
            'tie_handling' => ['sometimes', Rule::in(['competition_rank', 'dense_rank', 'roll_tiebreak'])],
            'allow_failed_in_merit' => ['sometimes', 'boolean'],
            'public_lookup_enabled' => ['sometimes', 'boolean'],
        ]);

        return $this->success(
            $this->examConfigService->createExam($validated, $request->user()),
            __('Exam configured successfully.'),
            201
        );
    }

    public function configureSubject(Request $request, Exam $exam): JsonResponse
    {
        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'full_marks' => ['required', 'numeric', 'gt:0'],
            'pass_marks' => ['required', 'numeric', 'min:0', 'lte:full_marks'],
            'is_optional' => ['sometimes', 'boolean'],
            'include_in_total' => ['sometimes', 'boolean'],
            'display_order' => ['sometimes', 'integer', 'min:1'],
            'components' => ['required', 'array', 'min:1'],
            'components.*.name' => ['required', 'string', 'max:64'],
            'components.*.name_bn' => ['nullable', 'string', 'max:64'],
            'components.*.code' => ['required', 'string', 'max:32'],
            'components.*.max_marks' => ['required', 'numeric', 'gt:0'],
            'components.*.pass_marks' => ['nullable', 'numeric', 'min:0'],
            'components.*.weight' => ['sometimes', 'numeric', 'gt:0'],
        ]);

        return $this->success(
            $this->examConfigService->configureExamSubject($exam, $validated, $validated['components'], $request->user()),
            __('Exam subject and components configured.'),
            201
        );
    }
}
