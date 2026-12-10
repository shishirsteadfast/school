<?php

namespace App\Domains\Fee\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    /**
     * 1 & 2. Daily or date-range collection report.
     *
     * @return array<string, mixed>
     */
    public function collectionByDateRange(string $fromDate, string $toDate): array
    {
        $daily = Payment::query()
            ->where('status', 'completed')
            ->whereDate('paid_at', '>=', $fromDate)
            ->whereDate('paid_at', '<=', $toDate)
            ->selectRaw('DATE(paid_at) as collection_date, COUNT(*) as transaction_count, COALESCE(SUM(amount), 0) as total_amount')
            ->groupByRaw('DATE(paid_at)')
            ->orderBy('collection_date')
            ->get();

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'grand_total' => number_format((float) $daily->sum('total_amount'), 2, '.', ''),
            'rows' => $daily,
        ];
    }

    /**
     * 3. Monthly collection report for a given year.
     *
     * @return array<string, mixed>
     */
    public function monthlyCollection(int $year): array
    {
        $rows = Payment::query()
            ->where('status', 'completed')
            ->whereYear('paid_at', $year)
            ->selectRaw('MONTH(paid_at) as month, COUNT(*) as transaction_count, COALESCE(SUM(amount), 0) as total_amount')
            ->groupByRaw('MONTH(paid_at)')
            ->orderBy('month')
            ->get();

        return [
            'year' => $year,
            'grand_total' => number_format((float) $rows->sum('total_amount'), 2, '.', ''),
            'rows' => $rows,
        ];
    }

    /**
     * 4. Class-wise collection report.
     */
    public function classWiseCollection(?int $sessionId = null, ?string $fromDate = null, ?string $toDate = null)
    {
        return DB::table('payment_allocations')
            ->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
            ->join('invoices', 'invoices.id', '=', 'payment_allocations.invoice_id')
            ->join('enrollments', function ($join): void {
                $join->on('enrollments.student_id', '=', 'invoices.student_id')
                    ->on('enrollments.academic_session_id', '=', 'invoices.academic_session_id');
            })
            ->join('school_classes', 'school_classes.id', '=', 'enrollments.school_class_id')
            ->where('payments.status', 'completed')
            ->when($sessionId, fn ($q) => $q->where('invoices.academic_session_id', $sessionId))
            ->when($fromDate, fn ($q) => $q->whereDate('payments.paid_at', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('payments.paid_at', '<=', $toDate))
            ->selectRaw('school_classes.id as school_class_id, school_classes.name as class_name, school_classes.name_bn as class_name_bn, COALESCE(SUM(payment_allocations.allocated_amount), 0) as total_collected')
            ->groupBy('school_classes.id', 'school_classes.name', 'school_classes.name_bn', 'school_classes.sequence')
            ->orderBy('school_classes.sequence')
            ->get();
    }

    /**
     * 5. Fee-type collection/billed breakdown.
     */
    public function feeTypeBreakdown(?int $sessionId = null)
    {
        return InvoiceItem::query()
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->join('fee_types', 'fee_types.id', '=', 'invoice_items.fee_type_id')
            ->where('invoices.status', '!=', 'cancelled')
            ->when($sessionId, fn ($q) => $q->where('invoices.academic_session_id', $sessionId))
            ->selectRaw('fee_types.id as fee_type_id, fee_types.name, fee_types.name_bn, COALESCE(SUM(invoice_items.base_amount), 0) as base_total, COALESCE(SUM(invoice_items.discount_amount), 0) as discount_total, COALESCE(SUM(invoice_items.payable_amount), 0) as payable_total')
            ->groupBy('fee_types.id', 'fee_types.name', 'fee_types.name_bn')
            ->orderBy('fee_types.name')
            ->get();
    }

    /**
     * 6. Student payment history.
     */
    public function studentPaymentHistory(int $studentId)
    {
        return Payment::query()
            ->with(['paymentMethod', 'receipt', 'allocations.invoice'])
            ->where('student_id', $studentId)
            ->orderByDesc('paid_at')
            ->paginate(20);
    }

    /**
     * 7 & 8. Outstanding due and overdue invoices.
     */
    public function dueReport(?int $sessionId = null, bool $onlyOverdue = false)
    {
        return Invoice::query()
            ->with(['student.activeEnrollment.schoolClass', 'academicSession'])
            ->whereIn('status', ['issued', 'partially_paid', 'overdue'])
            ->where('balance_due', '>', 0)
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->when($onlyOverdue, fn ($q) => $q->whereNotNull('due_date')->whereDate('due_date', '<', now()->toDateString()))
            ->orderBy('due_date')
            ->paginate(25);
    }

    /**
     * 9. Discount / waiver report.
     */
    public function discountReport(?int $sessionId = null)
    {
        return InvoiceItem::query()
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->leftJoin('fee_schemes', 'fee_schemes.id', '=', 'invoice_items.applied_scheme_id')
            ->where('invoices.status', '!=', 'cancelled')
            ->where('invoice_items.discount_amount', '>', 0)
            ->when($sessionId, fn ($q) => $q->where('invoices.academic_session_id', $sessionId))
            ->selectRaw('fee_schemes.id as fee_scheme_id, COALESCE(fee_schemes.name, "Other") as scheme_name, COUNT(*) as item_count, COALESCE(SUM(invoice_items.discount_amount), 0) as total_discount')
            ->groupBy('fee_schemes.id', 'fee_schemes.name')
            ->get();
    }

    /**
     * 10. Cashier-wise collection report.
     */
    public function cashierWiseCollection(?string $fromDate = null, ?string $toDate = null)
    {
        return Payment::query()
            ->join('users', 'users.id', '=', 'payments.received_by')
            ->where('payments.status', 'completed')
            ->when($fromDate, fn ($q) => $q->whereDate('payments.paid_at', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('payments.paid_at', '<=', $toDate))
            ->selectRaw('users.id as user_id, users.name, users.phone, COUNT(*) as payment_count, COALESCE(SUM(payments.amount), 0) as total_collected')
            ->groupBy('users.id', 'users.name', 'users.phone')
            ->orderByDesc('total_collected')
            ->get();
    }

    /**
     * 11. Cancelled / reversed transactions report.
     */
    public function cancelledAndReversedReport(): array
    {
        return [
            'cancelled_invoices' => Invoice::query()
                ->with('student:id,student_id_code,name,name_bn')
                ->where('status', 'cancelled')
                ->orderByDesc('cancelled_at')
                ->limit(50)
                ->get(),
            'reversed_payments' => Payment::query()
                ->with(['student:id,student_id_code,name,name_bn', 'receipt:id,payment_id,receipt_number,status'])
                ->where('status', 'reversed')
                ->orderByDesc('reversed_at')
                ->limit(50)
                ->get(),
        ];
    }
}
