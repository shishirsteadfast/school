<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Fee\Services\InvoiceAndPaymentService;
use App\Domains\Settings\Services\SchoolSettingsService;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Student;
use App\Support\ApiResponse;
use App\Support\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PaymentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly InvoiceAndPaymentService $paymentService,
        private readonly PdfService $pdfService,
        private readonly SchoolSettingsService $settings,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $payments = Payment::query()
            ->with(['student:id,student_id_code,name,name_bn', 'paymentMethod', 'receipt', 'receivedBy:id,name'])
            ->when($request->query('student_id'), fn ($q, $id) => $q->where('student_id', (int) $id))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', (string) $status))
            ->orderByDesc('id')
            ->paginate(min((int) $request->query('per_page', 15), 100));

        return $this->success($payments);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payer_name' => ['nullable', 'string', 'max:255'],
            'paid_at' => ['nullable', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:500'],
            'allocations' => ['required', 'array', 'min:1'],
            'allocations.*.invoice_id' => ['required', 'integer', 'exists:invoices,id'],
            'allocations.*.amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $student = Student::query()->findOrFail($validated['student_id']);
        $payment = $this->paymentService->recordPayment($student, $validated, $validated['allocations'], $request->user());

        return $this->success($payment, __('Payment collected and receipt issued.'), 201);
    }

    public function reverse(Request $request, Payment $payment): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        return $this->success(
            $this->paymentService->reversePayment($payment, $validated['reason'], $request->user()),
            __('Payment reversed.')
        );
    }

    public function receiptShow(Receipt $receipt): JsonResponse
    {
        $this->authorize('view', $receipt);

        return $this->success($receipt->load(['student', 'payment.paymentMethod', 'payment.allocations.invoice', 'issuedBy:id,name']));
    }

    public function receiptPdf(Receipt $receipt): Response
    {
        $this->authorize('view', $receipt);

        $receipt->increment('reprint_count');
        $receipt->load(['student', 'payment.paymentMethod', 'payment.allocations.invoice', 'issuedBy']);

        $binary = $this->pdfService->renderView('pdf.receipt', [
            'receipt' => $receipt,
            'schoolNameBn' => (string) $this->settings->get('school.name_bn', 'বিদ্যালয়'),
            'schoolNameEn' => (string) $this->settings->get('school.name_en', 'School'),
            'schoolAddress' => (string) $this->settings->get('school.address_bn', ''),
            'schoolPhone' => (string) $this->settings->get('school.phone', ''),
        ]);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$receipt->receipt_number}.pdf\"",
        ]);
    }
}
