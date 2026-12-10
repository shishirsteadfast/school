<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Promotion\Services\PromotionService;
use App\Http\Controllers\Controller;
use App\Models\PromotionBatch;
use App\Models\PromotionRule;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PromotionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly PromotionService $promotionService,
    ) {}

    public function rules(): JsonResponse
    {
        $rules = PromotionRule::query()
            ->with(['sourceClass', 'destinationClass'])
            ->orderBy('source_class_id')
            ->get();

        return $this->success($rules);
    }

    public function storeRule(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'name_bn' => ['nullable', 'string', 'max:150'],
            'source_session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'destination_session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'source_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'destination_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'is_graduation' => ['sometimes', 'boolean'],
            'minimum_gpa' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'minimum_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'max_failed_subjects' => ['sometimes', 'integer', 'min:0'],
            'require_all_compulsory_pass' => ['sometimes', 'boolean'],
            'allow_conditional_promotion' => ['sometimes', 'boolean'],
            'repeat_on_fail' => ['sometimes', 'boolean'],
            'require_approved_final_result' => ['sometimes', 'boolean'],
            'roll_generation_policy' => ['sometimes', Rule::in(['merit_order', 'previous_roll', 'auto_sequential'])],
        ]);

        return $this->success($this->promotionService->createRule($validated, $request->user()), __('Promotion rule saved.'), 201);
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'promotion_rule_id' => ['required', 'integer', 'exists:promotion_rules,id'],
            'source_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'destination_session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'exam_id' => ['nullable', 'integer', 'exists:exams,id'],
        ]);

        $rule = PromotionRule::query()->findOrFail($validated['promotion_rule_id']);

        $preview = $this->promotionService->preview(
            rule: $rule,
            sourceSessionId: (int) $validated['source_session_id'],
            destinationSessionId: isset($validated['destination_session_id']) ? (int) $validated['destination_session_id'] : null,
            examId: isset($validated['exam_id']) ? (int) $validated['exam_id'] : null,
        );

        return $this->success($preview);
    }

    public function execute(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'promotion_rule_id' => ['required', 'integer', 'exists:promotion_rules,id'],
            'source_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'destination_session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'destination_section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'exam_id' => ['nullable', 'integer', 'exists:exams,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'overrides' => ['nullable', 'array'],
            'overrides.*.student_id' => ['required_with:overrides', 'integer', 'exists:students,id'],
            'overrides.*.decision' => ['required_with:overrides', Rule::in(['promoted', 'conditional', 'repeated', 'graduated', 'manual_exception'])],
            'overrides.*.reason' => ['required_with:overrides', 'string', 'max:500'],
        ]);

        $rule = PromotionRule::query()->findOrFail($validated['promotion_rule_id']);
        $batch = $this->promotionService->execute($rule, $validated, $request->user());

        return $this->success($batch, __('Promotion batch executed successfully.'), 201);
    }

    public function history(): JsonResponse
    {
        $batches = PromotionBatch::query()
            ->with(['rule', 'sourceClass', 'destinationClass'])
            ->withCount('records')
            ->orderByDesc('id')
            ->paginate(20);

        return $this->success($batches);
    }
}
