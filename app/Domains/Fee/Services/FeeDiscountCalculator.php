<?php

namespace App\Domains\Fee\Services;

use App\Models\FeeScheme;
use App\Models\FeeSchemeRule;
use App\Models\FeeType;
use App\Models\Student;
use App\Models\StudentFeeScheme;
use App\Support\Money;

class FeeDiscountCalculator
{
    /**
     * Deterministically compute base, discount, payable amount, and audit snapshot for a fee item.
     *
     * @return array{
     *   base_amount: string,
     *   discount_amount: string,
     *   payable_amount: string,
     *   applied_scheme_id: int|null,
     *   snapshot: array<string, mixed>
     * }
     */
    public function calculateForItem(
        Student $student,
        FeeType $feeType,
        string|int|float $baseAmount,
        string $billingDate,
        ?int $academicSessionId = null,
        ?int $schoolClassId = null,
    ): array {
        $base = Money::normalize($baseAmount);

        if (! $feeType->is_discount_eligible || Money::compare($base, '0') <= 0) {
            return [
                'base_amount' => $base,
                'discount_amount' => '0.00',
                'payable_amount' => $base,
                'applied_scheme_id' => null,
                'snapshot' => [
                    'eligible' => $feeType->is_discount_eligible,
                    'billing_date' => $billingDate,
                    'applied_rules' => [],
                ],
            ];
        }

        $assignments = StudentFeeScheme::query()
            ->with(['feeScheme.rules'])
            ->where('student_id', $student->id)
            ->where('status', 'active')
            ->whereDate('start_date', '<=', $billingDate)
            ->where(function ($q) use ($billingDate): void {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $billingDate);
            })
            ->where(function ($q) use ($academicSessionId): void {
                $q->whereNull('academic_session_id');
                if ($academicSessionId !== null) {
                    $q->orWhere('academic_session_id', $academicSessionId);
                }
            })
            ->get()
            ->filter(function (StudentFeeScheme $assignment) use ($billingDate, $academicSessionId, $schoolClassId): bool {
                $scheme = $assignment->feeScheme;
                if (! $scheme || ! $scheme->is_active) {
                    return false;
                }
                if ($scheme->effective_from && $scheme->effective_from->toDateString() > $billingDate) {
                    return false;
                }
                if ($scheme->effective_to && $scheme->effective_to->toDateString() < $billingDate) {
                    return false;
                }
                if ($scheme->applicable_session_id !== null && $academicSessionId !== null && $scheme->applicable_session_id !== $academicSessionId) {
                    return false;
                }
                if ($scheme->applicable_class_id !== null && $schoolClassId !== null && $scheme->applicable_class_id !== $schoolClassId) {
                    return false;
                }

                return true;
            })
            ->sortBy(fn (StudentFeeScheme $a) => [$a->feeScheme->priority, $a->id])
            ->values();

        $remainingPayable = $base;
        $totalDiscount = '0.00';
        $primarySchemeId = null;
        $appliedRules = [];

        foreach ($assignments as $assignment) {
            /** @var FeeScheme $scheme */
            $scheme = $assignment->feeScheme;
            $rule = $this->resolveMatchingRule($scheme, $feeType->id);
            if (! $rule) {
                continue;
            }

            if (Money::compare($remainingPayable, '0') <= 0) {
                break;
            }

            $rawDiscount = $this->computeRuleDiscount($rule, $remainingPayable);

            if ($rule->max_discount_amount !== null) {
                $rawDiscount = Money::min($rawDiscount, $rule->max_discount_amount);
            }

            if ($scheme->max_discount_cap !== null) {
                $rawDiscount = Money::min($rawDiscount, $scheme->max_discount_cap);
            }

            $applied = Money::min($rawDiscount, $remainingPayable);
            if (Money::compare($applied, '0') <= 0) {
                continue;
            }

            $totalDiscount = Money::add($totalDiscount, $applied);
            $remainingPayable = Money::sub($remainingPayable, $applied);
            $primarySchemeId ??= $scheme->id;

            $appliedRules[] = [
                'scheme_id' => $scheme->id,
                'scheme_code' => $scheme->code,
                'scheme_name' => $scheme->name,
                'priority' => $scheme->priority,
                'rule_id' => $rule->id,
                'discount_type' => $rule->discount_type,
                'discount_value' => Money::normalize($rule->discount_value),
                'applied_amount' => $applied,
            ];

            if (! $scheme->allow_stacking) {
                break;
            }
        }

        return [
            'base_amount' => $base,
            'discount_amount' => $totalDiscount,
            'payable_amount' => Money::sub($base, $totalDiscount),
            'applied_scheme_id' => $primarySchemeId,
            'snapshot' => [
                'eligible' => true,
                'billing_date' => $billingDate,
                'applied_rules' => $appliedRules,
            ],
        ];
    }

    private function resolveMatchingRule(FeeScheme $scheme, int $feeTypeId): ?FeeSchemeRule
    {
        $activeRules = $scheme->rules->where('is_active', true);

        return $activeRules->firstWhere('fee_type_id', $feeTypeId)
            ?? $activeRules->firstWhere('fee_type_id', null);
    }

    private function computeRuleDiscount(FeeSchemeRule $rule, string $remainingPayable): string
    {
        if ($rule->is_exempt || $rule->discount_type === 'full_waiver') {
            return $remainingPayable;
        }

        return match ($rule->discount_type) {
            'percentage' => Money::percentage($remainingPayable, $rule->discount_value),
            'fixed' => Money::normalize($rule->discount_value),
            default => '0.00',
        };
    }
}
