<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Fee\Services\FeeConfigurationService;
use App\Http\Controllers\Controller;
use App\Models\FeeScheme;
use App\Models\Student;
use App\Models\StudentFeeScheme;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FeeSchemeController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly FeeConfigurationService $feeConfigService,
    ) {}

    public function index(): JsonResponse
    {
        $schemes = FeeScheme::query()
            ->with('rules.feeType')
            ->orderBy('priority')
            ->orderBy('name')
            ->get();

        return $this->success($schemes);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:32', Rule::unique('fee_schemes', 'code')],
            'description' => ['nullable', 'string', 'max:1000'],
            'benefit_type' => ['required', Rule::in(['percentage', 'fixed', 'full_waiver', 'mixed'])],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date'],
            'applicable_session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'applicable_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'requires_approval' => ['sometimes', 'boolean'],
            'priority' => ['sometimes', 'integer', 'min:1'],
            'max_discount_cap' => ['nullable', 'numeric', 'min:0'],
            'allow_stacking' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'rules' => ['required', 'array', 'min:1'],
            'rules.*.fee_type_id' => ['nullable', 'integer', 'exists:fee_types,id'],
            'rules.*.discount_type' => ['required', Rule::in(['percentage', 'fixed', 'full_waiver'])],
            'rules.*.discount_value' => ['nullable', 'numeric', 'min:0'],
            'rules.*.max_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'rules.*.is_exempt' => ['sometimes', 'boolean'],
        ]);

        $scheme = $this->feeConfigService->createFeeScheme($validated, $validated['rules'], $request->user());

        return $this->success($scheme, __('Fee concession scheme created.'), 201);
    }

    public function update(Request $request, FeeScheme $feeScheme): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'benefit_type' => ['sometimes', Rule::in(['percentage', 'fixed', 'full_waiver', 'mixed'])],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date'],
            'priority' => ['sometimes', 'integer', 'min:1'],
            'max_discount_cap' => ['nullable', 'numeric', 'min:0'],
            'allow_stacking' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'rules' => ['sometimes', 'array', 'min:1'],
            'rules.*.fee_type_id' => ['nullable', 'integer', 'exists:fee_types,id'],
            'rules.*.discount_type' => ['required_with:rules', Rule::in(['percentage', 'fixed', 'full_waiver'])],
            'rules.*.discount_value' => ['nullable', 'numeric', 'min:0'],
            'rules.*.max_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'rules.*.is_exempt' => ['sometimes', 'boolean'],
        ]);

        $updated = $this->feeConfigService->updateFeeScheme(
            scheme: $feeScheme,
            data: $validated,
            rules: $validated['rules'] ?? null,
            actor: $request->user(),
        );

        return $this->success($updated, __('Fee concession scheme updated.'));
    }

    public function assignToStudent(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'fee_scheme_id' => ['required', 'integer', 'exists:fee_schemes,id'],
            'academic_session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:500'],
            'auto_approve' => ['sometimes', 'boolean'],
        ]);

        $scheme = FeeScheme::query()->findOrFail($validated['fee_scheme_id']);
        $assignment = $this->feeConfigService->assignSchemeToStudent($student, $scheme, $validated, $request->user());

        return $this->success($assignment, __('Concession scheme assigned to student.'), 201);
    }

    public function studentSchemes(Student $student): JsonResponse
    {
        $items = StudentFeeScheme::query()
            ->with('feeScheme')
            ->where('student_id', $student->id)
            ->orderByDesc('id')
            ->get();

        return $this->success($items);
    }

    public function revokeStudentScheme(Request $request, StudentFeeScheme $studentFeeScheme): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        return $this->success(
            $this->feeConfigService->revokeStudentScheme($studentFeeScheme, $validated['reason'], $request->user()),
            __('Student concession scheme revoked.')
        );
    }
}
