<?php

namespace Tests\Feature\Phase3;

use App\Domains\Student\Services\StudentService;
use App\Models\AcademicSession;
use App\Models\FeeScheme;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\PaymentMethod;
use App\Models\SchoolClass;
use App\Models\User;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\FeeAndAccountingSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FeeAndCashAccountingTest extends TestCase
{
    use RefreshDatabase;

    private User $accountant;

    private AcademicSession $session;

    private SchoolClass $class6;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleAndPermissionSeeder::class,
            SchoolSettingsSeeder::class,
            AcademicBaselineSeeder::class,
            FeeAndAccountingSeeder::class,
        ]);

        $this->accountant = User::factory()->create(['phone' => '01822000001']);
        $this->accountant->assignRole('Accountant');
        $this->session = AcademicSession::query()->where('is_current', true)->firstOrFail();
        $this->class6 = SchoolClass::query()->where('code', 'C6')->firstOrFail();
    }

    public function test_scenario_f_dynamic_fee_assignment_invoice_cash_payment_and_pdf(): void
    {
        $admin = User::factory()->create(['phone' => '01822000002']);
        $admin->assignRole('School Admin');

        $student = app(StudentService::class)->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'name' => 'Rashedul Islam',
            'name_bn' => 'রাশেদুল ইসলাম',
            'guardian_name' => 'Mizanur Rahman',
            'guardian_phone' => '01822000010',
            'guardian_relationship' => 'father',
        ], $admin);

        Sanctum::actingAs($this->accountant);

        // Create dynamic fee type
        $feeRes = $this->postJson('/api/v1/fee-types', [
            'name' => 'Annual Study Tour Fee',
            'name_bn' => 'বার্ষিক শিক্ষা সফর ফি',
            'code' => 'STUDY_TOUR',
            'category' => 'event',
            'collection_frequency' => 'exam_event',
            'default_amount' => 650,
        ])->assertCreated();

        $feeTypeId = $feeRes->json('data.id');

        // Assign to class and prevent duplicate assignment for same period
        $this->postJson('/api/v1/fee-assignments', [
            'academic_session_id' => $this->session->id,
            'fee_type_id' => $feeTypeId,
            'period_key' => 'TOUR-2026',
            'school_class_id' => $this->class6->id,
        ])->assertCreated()
            ->assertJsonPath('data.assigned_count', 1);

        $assignmentId = $this->getJson("/api/v1/fee-assignments?student_id={$student->id}")
            ->assertOk()
            ->json('data.data.0.id');

        // Generate invoice idempotently
        $invPayload = [
            'student_id' => $student->id,
            'academic_session_id' => $this->session->id,
            'idempotency_key' => "inv-{$student->id}-tour-2026",
            'items' => [
                ['student_fee_assignment_id' => $assignmentId],
            ],
        ];

        $inv1 = $this->postJson('/api/v1/invoices', $invPayload)->assertCreated();
        $inv2 = $this->postJson('/api/v1/invoices', $invPayload)->assertCreated();
        $this->assertSame($inv1->json('data.id'), $inv2->json('data.id'));

        $invoiceId = $inv1->json('data.id');
        $this->assertSame('650.00', $inv1->json('data.total_payable'));

        // Invoice PDF renders Bangla UTF-8 PDF
        $pdfRes = $this->get("/api/v1/invoices/{$invoiceId}/pdf")->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // Collect full cash payment
        $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
        $payRes = $this->postJson('/api/v1/payments', [
            'student_id' => $student->id,
            'payment_method_id' => $cash->id,
            'idempotency_key' => "pay-{$invoiceId}-1",
            'amount' => 650,
            'payer_name' => 'Mizanur Rahman',
            'allocations' => [
                ['invoice_id' => $invoiceId, 'amount' => 650],
            ],
        ])->assertCreated();

        $receiptId = $payRes->json('data.receipt.id');
        $this->assertNotEmpty($payRes->json('data.receipt.receipt_number'));

        $receiptPdf = $this->get("/api/v1/receipts/{$receiptId}/pdf")->assertOk();
        $this->assertStringStartsWith('%PDF-', $receiptPdf->getContent());

        $this->assertDatabaseHas('invoices', [
            'id' => $invoiceId,
            'status' => 'paid',
            'balance_due' => '0.00',
        ]);
    }

    public function test_scenario_j_partial_payment_idempotency_reversal_and_historical_snapshot(): void
    {
        $admin = User::factory()->create(['phone' => '01822000003']);
        $admin->assignRole('School Admin');

        $student = app(StudentService::class)->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'name' => 'Farhan Sadik',
            'guardian_name' => 'Abdul Karim',
            'guardian_phone' => '01822000020',
            'guardian_relationship' => 'father',
        ], $admin);

        Sanctum::actingAs($this->accountant);

        // Assign Staff Student 25% scheme
        $staffScheme = FeeScheme::query()->where('code', 'STAFF25')->firstOrFail();
        $this->postJson("/api/v1/students/{$student->id}/fee-schemes", [
            'fee_scheme_id' => $staffScheme->id,
            'start_date' => '2026-01-01',
        ])->assertCreated();

        $tuition = FeeType::query()->where('code', 'TUITION')->firstOrFail();
        $invRes = $this->postJson('/api/v1/invoices', [
            'student_id' => $student->id,
            'academic_session_id' => $this->session->id,
            'items' => [
                ['fee_type_id' => $tuition->id, 'period_key' => '2026-02', 'amount' => 1000],
            ],
        ])->assertCreated();

        // 1000 - 25% = 750.00
        $invoiceId = $invRes->json('data.id');
        $this->assertSame('750.00', $invRes->json('data.total_payable'));

        // Later changing scheme rule to 50% must NOT alter already-issued invoice
        $this->putJson("/api/v1/fee-schemes/{$staffScheme->id}", [
            'rules' => [
                ['fee_type_id' => $tuition->id, 'discount_type' => 'percentage', 'discount_value' => 50],
            ],
        ])->assertOk();

        $this->assertSame('750.00', Invoice::query()->findOrFail($invoiceId)->total_payable);

        // Partial cash payment of 300.00
        $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
        $payPayload = [
            'student_id' => $student->id,
            'payment_method_id' => $cash->id,
            'idempotency_key' => "partial-{$invoiceId}-300",
            'amount' => 300,
            'allocations' => [['invoice_id' => $invoiceId, 'amount' => 300]],
        ];

        $pay1 = $this->postJson('/api/v1/payments', $payPayload)->assertCreated();
        // Duplicate request with same idempotency_key returns original payment without double-charging
        $pay2 = $this->postJson('/api/v1/payments', $payPayload)->assertCreated();
        $this->assertSame($pay1->json('data.id'), $pay2->json('data.id'));

        $invoice = Invoice::query()->findOrFail($invoiceId);
        $this->assertSame('300.00', $invoice->amount_paid);
        $this->assertSame('450.00', $invoice->balance_due);
        $this->assertSame('partially_paid', $invoice->status);

        // Payment reversal preserves ledger & restores invoice balance
        $paymentId = $pay1->json('data.id');
        $this->postJson("/api/v1/payments/{$paymentId}/reverse", [
            'reason' => 'Wrong receipt entry',
        ])->assertOk()
            ->assertJsonPath('data.status', 'reversed');

        $invoice->refresh();
        $this->assertSame('0.00', $invoice->amount_paid);
        $this->assertSame('750.00', $invoice->balance_due);
        $this->assertSame('issued', $invoice->status);

        $this->assertDatabaseHas('payments', ['id' => $paymentId, 'status' => 'reversed']);
        $this->assertDatabaseHas('receipts', ['payment_id' => $paymentId, 'status' => 'cancelled']);

        // Cancelled & Reversed report reflects reversal
        $this->getJson('/api/v1/reports/finance/cancelled-reversed')
            ->assertOk()
            ->assertJsonPath('data.reversed_payments.0.id', $paymentId);
    }
}
