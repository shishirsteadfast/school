<?php

namespace App\Domains\Fee\Services;

use App\Domains\Audit\Services\AuditLogger;
use App\Exceptions\DomainException;
use App\Models\Enrollment;
use App\Models\FeeScheme;
use App\Models\FeeSchemeRule;
use App\Models\FeeStructure;
use App\Models\FeeType;
use App\Models\PaymentMethod;
use App\Models\Student;
use App\Models\StudentFeeAssignment;
use App\Models\StudentFeeScheme;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class FeeConfigurationService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createFeeType(array $data, User $actor): FeeType
    {
        $feeType = FeeType::create([
            'name' => $data['name'],
            'name_bn' => $data['name_bn'] ?? null,
            'code' => strtoupper(trim((string) $data['code'])),
            'category' => $data['category'] ?? 'other',
            'collection_frequency' => $data['collection_frequency'] ?? 'one_time',
            'default_amount' => isset($data['default_amount']) ? Money::normalize($data['default_amount']) : null,
            'is_mandatory' => (bool) ($data['is_mandatory'] ?? true),
            'is_refundable' => (bool) ($data['is_refundable'] ?? false),
            'is_discount_eligible' => (bool) ($data['is_discount_eligible'] ?? true),
            'late_fee_enabled' => (bool) ($data['late_fee_enabled'] ?? false),
            'late_fee_type' => $data['late_fee_type'] ?? null,
            'late_fee_amount' => isset($data['late_fee_amount']) ? Money::normalize($data['late_fee_amount']) : null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        $this->auditLogger->log(
            event: 'fee_type.created',
            actor: $actor,
            auditable: $feeType,
            newValues: $feeType->toArray(),
        );

        return $feeType;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateFeeType(FeeType $feeType, array $data, User $actor): FeeType
    {
        $old = $feeType->toArray();

        $feeType->update([
            'name' => $data['name'] ?? $feeType->name,
            'name_bn' => array_key_exists('name_bn', $data) ? $data['name_bn'] : $feeType->name_bn,
            'code' => isset($data['code']) ? strtoupper(trim((string) $data['code'])) : $feeType->code,
            'category' => $data['category'] ?? $feeType->category,
            'collection_frequency' => $data['collection_frequency'] ?? $feeType->collection_frequency,
            'default_amount' => array_key_exists('default_amount', $data)
                ? ($data['default_amount'] !== null ? Money::normalize($data['default_amount']) : null)
                : $feeType->default_amount,
            'is_mandatory' => $data['is_mandatory'] ?? $feeType->is_mandatory,
            'is_refundable' => $data['is_refundable'] ?? $feeType->is_refundable,
            'is_discount_eligible' => $data['is_discount_eligible'] ?? $feeType->is_discount_eligible,
            'late_fee_enabled' => $data['late_fee_enabled'] ?? $feeType->late_fee_enabled,
            'late_fee_type' => array_key_exists('late_fee_type', $data) ? $data['late_fee_type'] : $feeType->late_fee_type,
            'late_fee_amount' => array_key_exists('late_fee_amount', $data)
                ? ($data['late_fee_amount'] !== null ? Money::normalize($data['late_fee_amount']) : null)
                : $feeType->late_fee_amount,
            'is_active' => $data['is_active'] ?? $feeType->is_active,
        ]);

        $this->auditLogger->log(
            event: 'fee_type.updated',
            actor: $actor,
            auditable: $feeType,
            oldValues: $old,
            newValues: $feeType->fresh()?->toArray(),
        );

        return $feeType->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function upsertFeeStructure(array $data, ?User $actor = null): FeeStructure
    {
        $feeType = FeeType::query()->findOrFail($data['fee_type_id']);
        if (! $feeType->is_active) {
            throw new DomainException(__('Inactive fee types cannot be added to fee structures.'), 'INACTIVE_FEE_TYPE', 422);
        }

        $structure = FeeStructure::query()->updateOrCreate(
            [
                'academic_session_id' => $data['academic_session_id'],
                'school_class_id' => $data['school_class_id'] ?? null,
                'section_id' => $data['section_id'] ?? null,
                'fee_type_id' => $feeType->id,
            ],
            [
                'amount' => Money::normalize($data['amount']),
                'due_day' => $data['due_day'] ?? null,
                'default_due_date' => $data['default_due_date'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]
        );

        $this->auditLogger->log(
            event: 'fee_structure.upserted',
            actor: $actor,
            auditable: $structure,
            newValues: $structure->toArray(),
        );

        return $structure->load(['academicSession', 'schoolClass', 'section', 'feeType']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $rules
     */
    public function createFeeScheme(array $data, array $rules, ?User $actor = null): FeeScheme
    {
        return DB::transaction(function () use ($data, $rules, $actor) {
            $scheme = FeeScheme::create([
                'name' => $data['name'],
                'name_bn' => $data['name_bn'] ?? null,
                'code' => strtoupper(trim((string) $data['code'])),
                'description' => $data['description'] ?? null,
                'benefit_type' => $data['benefit_type'] ?? 'percentage',
                'effective_from' => $data['effective_from'] ?? null,
                'effective_to' => $data['effective_to'] ?? null,
                'applicable_session_id' => $data['applicable_session_id'] ?? null,
                'applicable_class_id' => $data['applicable_class_id'] ?? null,
                'requires_approval' => (bool) ($data['requires_approval'] ?? false),
                'priority' => (int) ($data['priority'] ?? 100),
                'max_discount_cap' => isset($data['max_discount_cap']) ? Money::normalize($data['max_discount_cap']) : null,
                'allow_stacking' => (bool) ($data['allow_stacking'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            foreach ($rules as $rule) {
                FeeSchemeRule::create([
                    'fee_scheme_id' => $scheme->id,
                    'fee_type_id' => $rule['fee_type_id'] ?? null,
                    'discount_type' => $rule['discount_type'],
                    'discount_value' => Money::normalize($rule['discount_value'] ?? 0),
                    'max_discount_amount' => isset($rule['max_discount_amount']) ? Money::normalize($rule['max_discount_amount']) : null,
                    'is_exempt' => (bool) ($rule['is_exempt'] ?? ($rule['discount_type'] === 'full_waiver')),
                    'is_active' => (bool) ($rule['is_active'] ?? true),
                ]);
            }

            $this->auditLogger->log(
                event: 'fee_scheme.created',
                actor: $actor,
                auditable: $scheme,
                newValues: ['scheme' => $scheme->toArray(), 'rules' => $rules],
            );

            return $scheme->load('rules.feeType');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>|null  $rules
     */
    public function updateFeeScheme(FeeScheme $scheme, array $data, ?array $rules, User $actor): FeeScheme
    {
        return DB::transaction(function () use ($scheme, $data, $rules, $actor) {
            $old = $scheme->toArray();

            $scheme->update([
                'name' => $data['name'] ?? $scheme->name,
                'name_bn' => array_key_exists('name_bn', $data) ? $data['name_bn'] : $scheme->name_bn,
                'description' => array_key_exists('description', $data) ? $data['description'] : $scheme->description,
                'benefit_type' => $data['benefit_type'] ?? $scheme->benefit_type,
                'effective_from' => array_key_exists('effective_from', $data) ? $data['effective_from'] : $scheme->effective_from,
                'effective_to' => array_key_exists('effective_to', $data) ? $data['effective_to'] : $scheme->effective_to,
                'priority' => $data['priority'] ?? $scheme->priority,
                'max_discount_cap' => array_key_exists('max_discount_cap', $data)
                    ? ($data['max_discount_cap'] !== null ? Money::normalize($data['max_discount_cap']) : null)
                    : $scheme->max_discount_cap,
                'allow_stacking' => $data['allow_stacking'] ?? $scheme->allow_stacking,
                'is_active' => $data['is_active'] ?? $scheme->is_active,
            ]);

            if ($rules !== null) {
                $scheme->rules()->delete();
                foreach ($rules as $rule) {
                    FeeSchemeRule::create([
                        'fee_scheme_id' => $scheme->id,
                        'fee_type_id' => $rule['fee_type_id'] ?? null,
                        'discount_type' => $rule['discount_type'],
                        'discount_value' => Money::normalize($rule['discount_value'] ?? 0),
                        'max_discount_amount' => isset($rule['max_discount_amount']) ? Money::normalize($rule['max_discount_amount']) : null,
                        'is_exempt' => (bool) ($rule['is_exempt'] ?? ($rule['discount_type'] === 'full_waiver')),
                        'is_active' => (bool) ($rule['is_active'] ?? true),
                    ]);
                }
            }

            $this->auditLogger->log(
                event: 'fee_scheme.updated',
                actor: $actor,
                auditable: $scheme,
                oldValues: $old,
                newValues: $scheme->fresh('rules')->toArray(),
            );

            return $scheme->fresh('rules.feeType');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function assignSchemeToStudent(Student $student, FeeScheme $scheme, array $data, User $actor): StudentFeeScheme
    {
        if (! $scheme->is_active) {
            throw new DomainException(__('Inactive fee schemes cannot be newly assigned.'), 'INACTIVE_FEE_SCHEME', 422);
        }

        $status = $scheme->requires_approval && ! ($data['auto_approve'] ?? false) ? 'pending' : 'active';

        $assignment = StudentFeeScheme::create([
            'student_id' => $student->id,
            'fee_scheme_id' => $scheme->id,
            'academic_session_id' => $data['academic_session_id'] ?? null,
            'start_date' => $data['start_date'] ?? now()->toDateString(),
            'end_date' => $data['end_date'] ?? null,
            'reason' => $data['reason'] ?? null,
            'status' => $status,
            'assigned_by' => $actor->id,
            'approved_by' => $status === 'active' ? $actor->id : null,
            'approved_at' => $status === 'active' ? now() : null,
        ]);

        $this->auditLogger->log(
            event: 'student_fee_scheme.assigned',
            actor: $actor,
            auditable: $assignment,
            newValues: $assignment->toArray(),
            reason: $data['reason'] ?? null,
        );

        return $assignment->load(['student', 'feeScheme']);
    }

    public function revokeStudentScheme(StudentFeeScheme $assignment, string $reason, User $actor): StudentFeeScheme
    {
        $assignment->update([
            'status' => 'revoked',
            'revoked_by' => $actor->id,
            'revoked_at' => now(),
            'revoke_reason' => $reason,
        ]);

        $this->auditLogger->log(
            event: 'student_fee_scheme.revoked',
            actor: $actor,
            auditable: $assignment,
            newValues: ['status' => 'revoked'],
            reason: $reason,
        );

        return $assignment->fresh(['student', 'feeScheme']);
    }

    /**
     * Assign a fee to target students (individual IDs, or class/section) preventing duplicate student+period+fee_type.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, StudentFeeAssignment>
     */
    public function assignFee(array $data, User $actor): array
    {
        $feeType = FeeType::query()->findOrFail($data['fee_type_id']);
        if (! $feeType->is_active) {
            throw new DomainException(__('Inactive fee types cannot be newly assigned.'), 'INACTIVE_FEE_TYPE', 422);
        }

        $sessionId = (int) $data['academic_session_id'];
        $periodKey = trim((string) $data['period_key']);

        $studentIds = $this->resolveTargetStudentIds($data, $sessionId);
        if ($studentIds === []) {
            throw new DomainException(__('No matching active students found for fee assignment.'), 'NO_TARGET_STUDENTS', 422);
        }

        return DB::transaction(function () use ($data, $feeType, $sessionId, $periodKey, $studentIds, $actor) {
            $created = [];

            foreach ($studentIds as $studentId) {
                $exists = StudentFeeAssignment::query()
                    ->where('student_id', $studentId)
                    ->where('academic_session_id', $sessionId)
                    ->where('fee_type_id', $feeType->id)
                    ->where('period_key', $periodKey)
                    ->exists();

                if ($exists) {
                    if (count($studentIds) === 1) {
                        throw new DomainException(
                            __('Fee is already assigned for this student, fee type, and period.'),
                            'DUPLICATE_FEE_ASSIGNMENT',
                            422
                        );
                    }

                    continue;
                }

                $baseAmount = isset($data['amount'])
                    ? Money::normalize($data['amount'])
                    : $this->resolveStructureAmount($sessionId, $studentId, $feeType);

                $overrideAmount = isset($data['override_amount']) ? Money::normalize($data['override_amount']) : null;

                $created[] = StudentFeeAssignment::create([
                    'student_id' => $studentId,
                    'academic_session_id' => $sessionId,
                    'fee_type_id' => $feeType->id,
                    'period_key' => $periodKey,
                    'description' => $data['description'] ?? ($feeType->name.' — '.$periodKey),
                    'base_amount' => $baseAmount,
                    'override_amount' => $overrideAmount,
                    'override_reason' => $data['override_reason'] ?? null,
                    'due_date' => $data['due_date'] ?? null,
                    'status' => 'pending',
                    'assigned_by' => $actor->id,
                ]);
            }

            $this->auditLogger->log(
                event: 'fee.assigned',
                actor: $actor,
                newValues: [
                    'fee_type_id' => $feeType->id,
                    'academic_session_id' => $sessionId,
                    'period_key' => $periodKey,
                    'assigned_count' => count($created),
                ],
            );

            return $created;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePaymentMethod(PaymentMethod $method, array $data, User $actor): PaymentMethod
    {
        $old = $method->toArray();
        $method->update([
            'name' => $data['name'] ?? $method->name,
            'name_bn' => array_key_exists('name_bn', $data) ? $data['name_bn'] : $method->name_bn,
            'is_active' => $data['is_active'] ?? $method->is_active,
            'instructions' => array_key_exists('instructions', $data) ? $data['instructions'] : $method->instructions,
        ]);

        $this->auditLogger->log(
            event: 'payment_method.updated',
            actor: $actor,
            auditable: $method,
            oldValues: $old,
            newValues: $method->fresh()?->toArray(),
        );

        return $method->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<int>
     */
    private function resolveTargetStudentIds(array $data, int $sessionId): array
    {
        if (! empty($data['student_ids']) && is_array($data['student_ids'])) {
            return array_values(array_unique(array_map('intval', $data['student_ids'])));
        }

        if (! empty($data['student_id'])) {
            return [(int) $data['student_id']];
        }

        return Enrollment::query()
            ->where('academic_session_id', $sessionId)
            ->where('status', 'active')
            ->when(! empty($data['school_class_id']), fn ($q) => $q->where('school_class_id', (int) $data['school_class_id']))
            ->when(! empty($data['section_id']), fn ($q) => $q->where('section_id', (int) $data['section_id']))
            ->pluck('student_id')
            ->unique()
            ->values()
            ->all();
    }

    private function resolveStructureAmount(int $sessionId, int $studentId, FeeType $feeType): string
    {
        $enrollment = Enrollment::query()
            ->where('student_id', $studentId)
            ->where('academic_session_id', $sessionId)
            ->where('status', 'active')
            ->first();

        if ($enrollment) {
            $structure = FeeStructure::query()
                ->where('academic_session_id', $sessionId)
                ->where('fee_type_id', $feeType->id)
                ->where('is_active', true)
                ->where(function ($q) use ($enrollment): void {
                    $q->where('school_class_id', $enrollment->school_class_id)->orWhereNull('school_class_id');
                })
                ->orderByRaw('school_class_id IS NULL ASC')
                ->first();

            if ($structure) {
                return Money::normalize($structure->amount);
            }
        }

        if ($feeType->default_amount !== null) {
            return Money::normalize($feeType->default_amount);
        }

        throw new DomainException(
            __('No fee structure or default amount found for :fee.', ['fee' => $feeType->name]),
            'MISSING_FEE_AMOUNT',
            422
        );
    }
}
