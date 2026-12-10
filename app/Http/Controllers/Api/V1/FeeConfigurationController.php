<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Fee\Services\FeeConfigurationService;
use App\Http\Controllers\Controller;
use App\Models\FeeStructure;
use App\Models\FeeType;
use App\Models\PaymentMethod;
use App\Models\StudentFeeAssignment;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FeeConfigurationController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly FeeConfigurationService $feeConfigService,
    ) {}

    public function paymentMethods(): JsonResponse
    {
        return $this->success(PaymentMethod::query()->orderByDesc('is_default')->orderBy('name')->get());
    }

    public function updatePaymentMethod(Request $request, PaymentMethod $paymentMethod): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'name_bn' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
            'instructions' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->success(
            $this->feeConfigService->updatePaymentMethod($paymentMethod, $validated, $request->user()),
            __('Payment method updated.')
        );
    }

    public function feeTypes(Request $request): JsonResponse
    {
        $types = FeeType::query()
            ->when($request->boolean('only_active'), fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get();

        return $this->success($types);
    }

    public function storeFeeType(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:32', Rule::unique('fee_types', 'code')],
            'category' => ['nullable', 'string', 'max:64'],
            'collection_frequency' => ['required', Rule::in(['one_time', 'monthly', 'quarterly', 'yearly', 'exam_event', 'custom'])],
            'default_amount' => ['nullable', 'numeric', 'min:0'],
            'is_mandatory' => ['sometimes', 'boolean'],
            'is_refundable' => ['sometimes', 'boolean'],
            'is_discount_eligible' => ['sometimes', 'boolean'],
            'late_fee_enabled' => ['sometimes', 'boolean'],
            'late_fee_type' => ['nullable', Rule::in(['fixed', 'percentage'])],
            'late_fee_amount' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return $this->success(
            $this->feeConfigService->createFeeType($validated, $request->user()),
            __('Fee type created.'),
            201
        );
    }

    public function updateFeeType(Request $request, FeeType $feeType): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'code' => ['sometimes', 'required', 'string', 'max:32', Rule::unique('fee_types', 'code')->ignore($feeType->id)],
            'category' => ['nullable', 'string', 'max:64'],
            'collection_frequency' => ['sometimes', Rule::in(['one_time', 'monthly', 'quarterly', 'yearly', 'exam_event', 'custom'])],
            'default_amount' => ['nullable', 'numeric', 'min:0'],
            'is_mandatory' => ['sometimes', 'boolean'],
            'is_refundable' => ['sometimes', 'boolean'],
            'is_discount_eligible' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return $this->success(
            $this->feeConfigService->updateFeeType($feeType, $validated, $request->user()),
            __('Fee type updated.')
        );
    }

    public function feeStructures(Request $request): JsonResponse
    {
        $structures = FeeStructure::query()
            ->with(['academicSession', 'schoolClass', 'section', 'feeType'])
            ->when($request->query('academic_session_id'), fn ($q, $id) => $q->where('academic_session_id', (int) $id))
            ->when($request->query('school_class_id'), fn ($q, $id) => $q->where('school_class_id', (int) $id))
            ->orderByDesc('id')
            ->get();

        return $this->success($structures);
    }

    public function storeFeeStructure(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'fee_type_id' => ['required', 'integer', 'exists:fee_types,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'due_day' => ['nullable', 'integer', 'min:1', 'max:28'],
            'default_due_date' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return $this->success(
            $this->feeConfigService->upsertFeeStructure($validated, $request->user()),
            __('Fee structure saved.'),
            201
        );
    }

    public function assignFees(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'fee_type_id' => ['required', 'integer', 'exists:fee_types,id'],
            'period_key' => ['required', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:255'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'exists:students,id'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'override_amount' => ['nullable', 'numeric', 'min:0'],
            'override_reason' => ['nullable', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
        ]);

        $assignments = $this->feeConfigService->assignFee($validated, $request->user());

        return $this->success([
            'assigned_count' => count($assignments),
            'assignments' => $assignments,
        ], __('Fees assigned successfully.'), 201);
    }

    public function studentFeeAssignments(Request $request): JsonResponse
    {
        $rows = StudentFeeAssignment::query()
            ->with(['student:id,student_id_code,name,name_bn', 'feeType:id,name,name_bn,code'])
            ->when($request->query('student_id'), fn ($q, $id) => $q->where('student_id', (int) $id))
            ->when($request->query('academic_session_id'), fn ($q, $id) => $q->where('academic_session_id', (int) $id))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', (string) $status))
            ->orderByDesc('id')
            ->paginate(min((int) $request->query('per_page', 20), 100));

        return $this->success($rows);
    }
}
