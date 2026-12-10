<?php

namespace App\Domains\Fee\Services;

use App\Domains\Admission\Services\IdentifierGeneratorService;
use App\Domains\Audit\Services\AuditLogger;
use App\Exceptions\DomainException;
use App\Models\AcademicSession;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PaymentMethod;
use App\Models\Receipt;
use App\Models\Student;
use App\Models\StudentFeeAssignment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class InvoiceAndPaymentService
{
    public function __construct(
        private readonly FeeDiscountCalculator $discountCalculator,
        private readonly IdentifierGeneratorService $identifierGenerator,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Generate an idempotent invoice with immutable discount snapshots (SRS §9.5, §10.4).
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $items
     */
    public function generateInvoice(Student $student, array $data, array $items, User $actor): Invoice
    {
        $idempotencyKey = $data['idempotency_key'] ?? null;

        return DB::transaction(function () use ($student, $data, $items, $actor, $idempotencyKey) {
            if ($idempotencyKey) {
                $existing = Invoice::query()->where('idempotency_key', $idempotencyKey)->with(['items.feeType', 'student'])->first();
                if ($existing) {
                    return $existing;
                }
            }

            $session = AcademicSession::query()->findOrFail($data['academic_session_id']);
            $issueDate = $data['issue_date'] ?? now()->toDateString();
            $enrollment = $student->enrollments()
                ->where('academic_session_id', $session->id)
                ->where('status', 'active')
                ->first();

            if ($items === []) {
                throw new DomainException(__('An invoice must contain at least one fee item.'), 'EMPTY_INVOICE', 422);
            }

            $subtotal = '0.00';
            $discountTotal = '0.00';
            $totalPayable = '0.00';
            $preparedItems = [];

            foreach ($items as $itemInput) {
                $assignment = null;
                if (! empty($itemInput['student_fee_assignment_id'])) {
                    /** @var StudentFeeAssignment $assignment */
                    $assignment = StudentFeeAssignment::query()
                        ->whereKey((int) $itemInput['student_fee_assignment_id'])
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($assignment->student_id !== $student->id) {
                        throw new DomainException(__('Fee assignment does not belong to this student.'), 'INVALID_ASSIGNMENT', 422);
                    }

                    if ($assignment->status === 'invoiced') {
                        throw new DomainException(__('This fee assignment is already invoiced.'), 'ALREADY_INVOICED', 422);
                    }

                    $feeType = FeeType::query()->findOrFail($assignment->fee_type_id);
                    $baseAmount = $assignment->override_amount ?? $assignment->base_amount;
                    $periodKey = $assignment->period_key;
                    $description = $assignment->description ?: $feeType->name;
                } else {
                    $feeType = FeeType::query()->findOrFail($itemInput['fee_type_id']);
                    if (! $feeType->is_active) {
                        throw new DomainException(__('Inactive fee types cannot be newly billed.'), 'INACTIVE_FEE_TYPE', 422);
                    }
                    $baseAmount = $itemInput['amount'] ?? $feeType->default_amount;
                    if ($baseAmount === null) {
                        throw new DomainException(__('Fee amount is required.'), 'MISSING_FEE_AMOUNT', 422);
                    }
                    $periodKey = $itemInput['period_key'] ?? null;
                    $description = $itemInput['description'] ?? ($periodKey ? "{$feeType->name} ({$periodKey})" : $feeType->name);
                }

                $calc = $this->discountCalculator->calculateForItem(
                    student: $student,
                    feeType: $feeType,
                    baseAmount: $baseAmount,
                    billingDate: $issueDate,
                    academicSessionId: $session->id,
                    schoolClassId: $enrollment?->school_class_id,
                );

                $subtotal = Money::add($subtotal, $calc['base_amount']);
                $discountTotal = Money::add($discountTotal, $calc['discount_amount']);
                $totalPayable = Money::add($totalPayable, $calc['payable_amount']);

                $preparedItems[] = [
                    'assignment' => $assignment,
                    'fee_type_id' => $feeType->id,
                    'period_key' => $periodKey,
                    'description' => $description,
                    'base_amount' => $calc['base_amount'],
                    'discount_amount' => $calc['discount_amount'],
                    'payable_amount' => $calc['payable_amount'],
                    'applied_scheme_id' => $calc['applied_scheme_id'],
                    'calculation_snapshot' => $calc['snapshot'],
                ];
            }

            $initialStatus = Money::compare($totalPayable, '0') === 0 ? 'paid' : 'issued';

            $invoice = Invoice::create([
                'invoice_number' => $this->identifierGenerator->generateInvoiceNumber($session),
                'idempotency_key' => $idempotencyKey,
                'student_id' => $student->id,
                'academic_session_id' => $session->id,
                'issue_date' => $issueDate,
                'due_date' => $data['due_date'] ?? null,
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'total_payable' => $totalPayable,
                'amount_paid' => '0.00',
                'balance_due' => $totalPayable,
                'status' => $initialStatus,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            foreach ($preparedItems as $row) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'student_fee_assignment_id' => $row['assignment']?->id,
                    'fee_type_id' => $row['fee_type_id'],
                    'period_key' => $row['period_key'],
                    'description' => $row['description'],
                    'base_amount' => $row['base_amount'],
                    'discount_amount' => $row['discount_amount'],
                    'payable_amount' => $row['payable_amount'],
                    'applied_scheme_id' => $row['applied_scheme_id'],
                    'calculation_snapshot' => $row['calculation_snapshot'],
                ]);

                if ($row['assignment']) {
                    $row['assignment']->update(['status' => 'invoiced']);
                }
            }

            $this->auditLogger->log(
                event: 'invoice.created',
                actor: $actor,
                auditable: $invoice,
                newValues: [
                    'invoice_number' => $invoice->invoice_number,
                    'subtotal' => $subtotal,
                    'discount_total' => $discountTotal,
                    'total_payable' => $totalPayable,
                ],
            );

            return $invoice->load(['student', 'academicSession', 'items.feeType', 'items.appliedScheme']);
        });
    }

    public function cancelInvoice(Invoice $invoice, string $reason, User $actor): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason, $actor) {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'cancelled') {
                throw new DomainException(__('Invoice is already cancelled.'), 'ALREADY_CANCELLED', 422);
            }

            if (Money::compare($locked->amount_paid, '0') > 0) {
                throw new DomainException(__('Reverse existing payments before cancelling this invoice.'), 'INVOICE_HAS_PAYMENTS', 422);
            }

            $oldStatus = $locked->status;

            $locked->update([
                'status' => 'cancelled',
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            $assignmentIds = $locked->items()->whereNotNull('student_fee_assignment_id')->pluck('student_fee_assignment_id');
            if ($assignmentIds->isNotEmpty()) {
                StudentFeeAssignment::query()->whereIn('id', $assignmentIds)->update(['status' => 'pending']);
            }

            $this->auditLogger->log(
                event: 'invoice.cancelled',
                actor: $actor,
                auditable: $locked,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => 'cancelled'],
                reason: $reason,
            );

            return $locked->fresh(['student', 'items']);
        });
    }

    /**
     * Record a transactional cash/manual payment against one or more invoices and issue receipt (SRS §10.5, §10.6).
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array{invoice_id: int, amount: string|int|float}>  $allocations
     */
    public function recordPayment(Student $student, array $data, array $allocations, User $actor): Payment
    {
        $idempotencyKey = $data['idempotency_key'] ?? null;

        return DB::transaction(function () use ($student, $data, $allocations, $actor, $idempotencyKey) {
            if ($idempotencyKey) {
                $existing = Payment::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->with(['receipt', 'allocations.invoice', 'paymentMethod', 'student'])
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }

            $method = PaymentMethod::query()->findOrFail($data['payment_method_id']);
            if (! $method->is_active) {
                throw new DomainException(__('Selected payment method is inactive.'), 'INACTIVE_PAYMENT_METHOD', 422);
            }

            $paymentAmount = Money::normalize($data['amount']);
            if (Money::compare($paymentAmount, '0') <= 0) {
                throw new DomainException(__('Payment amount must be greater than zero.'), 'INVALID_PAYMENT_AMOUNT', 422);
            }

            $allocatedTotal = '0.00';
            foreach ($allocations as $alloc) {
                $amt = Money::normalize($alloc['amount']);
                if (Money::compare($amt, '0') <= 0) {
                    throw new DomainException(__('Allocation amount must be positive.'), 'INVALID_ALLOCATION', 422);
                }
                $allocatedTotal = Money::add($allocatedTotal, $amt);
            }

            if (Money::compare($allocatedTotal, $paymentAmount) !== 0) {
                throw new DomainException(
                    __('Allocated invoice amounts must equal total payment amount.'),
                    'ALLOCATION_MISMATCH',
                    422
                );
            }

            $paidAt = $data['paid_at'] ?? now();

            $payment = Payment::create([
                'payment_reference' => $this->identifierGenerator->generatePaymentReference(),
                'idempotency_key' => $idempotencyKey,
                'student_id' => $student->id,
                'payment_method_id' => $method->id,
                'amount' => $paymentAmount,
                'paid_at' => $paidAt,
                'reference_no' => $data['reference_no'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'status' => 'completed',
                'received_by' => $actor->id,
            ]);

            foreach ($allocations as $alloc) {
                /** @var Invoice $invoice */
                $invoice = Invoice::query()->whereKey((int) $alloc['invoice_id'])->lockForUpdate()->firstOrFail();

                if ($invoice->student_id !== $student->id) {
                    throw new DomainException(__('Invoice does not belong to selected student.'), 'INVOICE_STUDENT_MISMATCH', 422);
                }

                if ($invoice->status === 'cancelled') {
                    throw new DomainException(__('Cannot collect payment for a cancelled invoice.'), 'CANCELLED_INVOICE', 422);
                }

                $allocAmount = Money::normalize($alloc['amount']);
                if (Money::compare($allocAmount, $invoice->balance_due) > 0) {
                    throw new DomainException(
                        __('Payment exceeds outstanding balance for invoice :num.', ['num' => $invoice->invoice_number]),
                        'EXCEEDS_BALANCE_DUE',
                        422
                    );
                }

                PaymentAllocation::create([
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoice->id,
                    'allocated_amount' => $allocAmount,
                ]);

                $newPaid = Money::add($invoice->amount_paid, $allocAmount);
                $newDue = Money::sub($invoice->total_payable, $newPaid);
                $newStatus = Money::compare($newDue, '0') === 0 ? 'paid' : 'partially_paid';

                $invoice->update([
                    'amount_paid' => $newPaid,
                    'balance_due' => $newDue,
                    'status' => $newStatus,
                ]);
            }

            Receipt::create([
                'receipt_number' => $this->identifierGenerator->generateReceiptNumber(),
                'payment_id' => $payment->id,
                'student_id' => $student->id,
                'payer_name' => $data['payer_name'] ?? $student->name,
                'total_amount' => $paymentAmount,
                'issued_at' => $paidAt,
                'issued_by' => $actor->id,
                'status' => 'active',
            ]);

            $this->auditLogger->log(
                event: 'payment.collected',
                actor: $actor,
                auditable: $payment,
                newValues: [
                    'payment_reference' => $payment->payment_reference,
                    'amount' => $paymentAmount,
                    'allocations' => $allocations,
                ],
            );

            return $payment->load(['receipt', 'allocations.invoice', 'paymentMethod', 'student', 'receivedBy']);
        });
    }

    public function reversePayment(Payment $payment, string $reason, User $actor): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $actor) {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'reversed') {
                throw new DomainException(__('Payment is already reversed.'), 'ALREADY_REVERSED', 422);
            }

            $locked->update([
                'status' => 'reversed',
                'reversed_by' => $actor->id,
                'reversed_at' => now(),
                'reversal_reason' => $reason,
            ]);

            if ($locked->receipt) {
                $locked->receipt->update([
                    'status' => 'cancelled',
                    'cancelled_by' => $actor->id,
                    'cancelled_at' => now(),
                    'cancellation_reason' => $reason,
                ]);
            }

            foreach ($locked->allocations as $allocation) {
                /** @var Invoice $invoice */
                $invoice = Invoice::query()->whereKey($allocation->invoice_id)->lockForUpdate()->firstOrFail();

                $newPaid = Money::max('0.00', Money::sub($invoice->amount_paid, $allocation->allocated_amount));
                $newDue = Money::sub($invoice->total_payable, $newPaid);

                $newStatus = 'issued';
                if (Money::compare($newDue, '0') === 0) {
                    $newStatus = 'paid';
                } elseif (Money::compare($newPaid, '0') > 0) {
                    $newStatus = 'partially_paid';
                } elseif ($invoice->due_date && $invoice->due_date->isPast()) {
                    $newStatus = 'overdue';
                }

                $invoice->update([
                    'amount_paid' => $newPaid,
                    'balance_due' => $newDue,
                    'status' => $newStatus,
                ]);
            }

            $this->auditLogger->log(
                event: 'payment.reversed',
                actor: $actor,
                auditable: $locked,
                oldValues: ['status' => 'completed'],
                newValues: ['status' => 'reversed'],
                reason: $reason,
            );

            return $locked->fresh(['receipt', 'allocations.invoice', 'paymentMethod', 'student']);
        });
    }
}
