<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Fee\Services\InvoiceAndPaymentService;
use App\Domains\Settings\Services\SchoolSettingsService;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Student;
use App\Support\ApiResponse;
use App\Support\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InvoiceController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly InvoiceAndPaymentService $invoiceService,
        private readonly PdfService $pdfService,
        private readonly SchoolSettingsService $settings,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Invoice::class);

        $search = trim((string) $request->query('search', ''));

        $invoices = Invoice::query()
            ->with(['student:id,student_id_code,name,name_bn', 'academicSession:id,name,name_bn'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('student', fn ($sq) => $sq->where('student_id_code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
            })
            ->when($request->query('student_id'), fn ($q, $id) => $q->where('student_id', (int) $id))
            ->when($request->query('academic_session_id'), fn ($q, $id) => $q->where('academic_session_id', (int) $id))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', (string) $status))
            ->orderByDesc('id')
            ->paginate(min((int) $request->query('per_page', 15), 100));

        return $this->success($invoices);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'issue_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.student_fee_assignment_id' => ['nullable', 'integer', 'exists:student_fee_assignments,id'],
            'items.*.fee_type_id' => ['required_without:items.*.student_fee_assignment_id', 'integer', 'exists:fee_types,id'],
            'items.*.period_key' => ['nullable', 'string', 'max:64'],
            'items.*.description' => ['nullable', 'string', 'max:255'],
            'items.*.amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $student = Student::query()->findOrFail($validated['student_id']);
        $invoice = $this->invoiceService->generateInvoice($student, $validated, $validated['items'], $request->user());

        return $this->success($invoice, __('Invoice generated successfully.'), 201);
    }

    public function show(Invoice $invoice): JsonResponse
    {
        $this->authorize('view', $invoice);

        return $this->success($invoice->load(['student', 'academicSession', 'items.feeType', 'items.appliedScheme', 'allocations.payment.receipt']));
    }

    public function cancel(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('cancel', $invoice);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        return $this->success(
            $this->invoiceService->cancelInvoice($invoice, $validated['reason'], $request->user()),
            __('Invoice cancelled.')
        );
    }

    public function pdf(Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);

        $invoice->load(['student', 'academicSession', 'items.feeType']);

        $binary = $this->pdfService->renderView('pdf.invoice', [
            'invoice' => $invoice,
            'schoolNameBn' => (string) $this->settings->get('school.name_bn', 'বিদ্যালয়'),
            'schoolNameEn' => (string) $this->settings->get('school.name_en', 'School'),
            'schoolAddress' => (string) $this->settings->get('school.address_bn', ''),
            'schoolPhone' => (string) $this->settings->get('school.phone', ''),
            'cashInstructions' => (string) $this->settings->get('finance.cash_office_instructions_bn', ''),
        ]);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$invoice->invoice_number}.pdf\"",
        ]);
    }
}
