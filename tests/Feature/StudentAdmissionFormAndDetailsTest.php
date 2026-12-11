<?php

namespace Tests\Feature;

use App\Domains\Admission\Services\AdmissionService;
use App\Models\AcademicSession;
use App\Models\AttendanceStatus;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\CertificateTemplate;
use App\Models\Exam;
use App\Models\ExamStudentResult;
use App\Models\ExamSubject;
use App\Models\ExamSubjectResult;
use App\Models\ExamType;
use App\Models\FeeType;
use App\Models\Homework;
use App\Models\HomeworkCompletion;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\IssuedCertificate;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PaymentMethod;
use App\Models\Receipt;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\AdditionalModulesSeeder;
use Database\Seeders\ExamAndResultSeeder;
use Database\Seeders\FeeAndAccountingSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentAdmissionFormAndDetailsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicSession $session;

    private SchoolClass $class3;

    private SchoolClass $class4;

    private Section $class3SectionA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            SchoolSettingsSeeder::class,
            AcademicBaselineSeeder::class,
            FeeAndAccountingSeeder::class,
            ExamAndResultSeeder::class,
            AdditionalModulesSeeder::class,
        ]);

        $this->admin = User::factory()->create(['phone' => '01777000001']);
        $this->admin->assignRole('School Admin');

        $this->session = AcademicSession::query()->where('is_current', true)->firstOrFail();
        $this->class3 = SchoolClass::query()->where('code', 'C3')->firstOrFail();
        $this->class4 = SchoolClass::query()->where('code', 'C4')->firstOrFail();
        $this->class3SectionA = Section::query()->where('school_class_id', $this->class3->id)->where('code', 'A')->firstOrFail();
    }

    public function test_create_edit_photo_and_pdf_follow_exact_admission_form_fields(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->admin);

        $photo = UploadedFile::fake()->image('applicant.jpg', 300, 360);

        $createRes = $this->post('/api/v1/students', [
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'section_id' => $this->class3SectionA->id,
            'form_number' => 'FRM-2026-9001',
            'name_bn' => 'সাকিব আল হাসান',
            'name' => 'SAKIB AL HASAN',
            'birth_registration_no' => '20169876543210123',
            'date_of_birth' => '2016-05-15',
            'gender' => 'male',
            'blood_group' => 'O+',
            'father_name_bn' => 'মোঃ কামাল উদ্দিন',
            'father_name' => 'MD. KAMAL UDDIN',
            'father_occupation' => 'ব্যবসা',
            'father_nid' => '1984000011112',
            'father_phone' => '01777111222',
            'father_alt_phone' => '01877111222',
            'father_village' => 'পান্ডুল',
            'father_post_office' => 'পান্ডুল',
            'father_upazila' => 'উলিপুর',
            'father_district' => 'কুড়িগ্রাম',
            'mother_name_bn' => 'মোছাঃ সালেহা বেগম',
            'mother_name' => 'MOST. SALEHA BEGUM',
            'mother_occupation' => 'গৃহিণী',
            'mother_nid' => '1990000011112',
            'mother_phone' => '01777333444',
            'mother_alt_phone' => '01977333444',
            'mother_village' => 'পান্ডুল',
            'mother_post_office' => 'পান্ডুল',
            'mother_upazila' => 'উলিপুর',
            'mother_district' => 'কুড়িগ্রাম',
            'previous_school' => 'পান্ডুল মডেল প্রাথমিক বিদ্যালয়',
            'previous_result' => 'GPA 5.00',
            'tc_number_date' => 'TC-2026-44 / 05-01-2026',
            'student_signature' => 'সাকিব আল হাসান',
            'guardian_signature' => 'মোঃ কামাল উদ্দিন',
            'primary_guardian' => 'father',
            'photo' => $photo,
        ])->assertCreated();

        $studentId = $createRes->json('data.id');
        $student = Student::query()->findOrFail($studentId);

        $this->assertSame('FRM-2026-9001', $student->form_number);
        $this->assertSame('সাকিব আল হাসান', $student->name_bn);
        $this->assertSame('SAKIB AL HASAN', $student->name);
        $this->assertSame('20169876543210123', $student->birth_registration_no);
        $this->assertSame('মোঃ কামাল উদ্দিন', $student->father_name_bn);
        $this->assertSame('MD. KAMAL UDDIN', $student->father_name);
        $this->assertSame('পান্ডুল', $student->father_village);
        $this->assertSame('মোছাঃ সালেহা বেগম', $student->mother_name_bn);
        $this->assertSame('GPA 5.00', $student->previous_result);
        $this->assertSame('TC-2026-44 / 05-01-2026', $student->tc_number_date);
        $this->assertNotNull($student->photo_path);
        Storage::disk('local')->assertExists($student->photo_path);

        // Auto-linked father as primary guardian
        $this->assertDatabaseHas('guardians', ['phone' => '01777111222', 'occupation' => 'ব্যবসা']);

        // Photo streams cleanly
        $this->get("/api/v1/students/{$student->id}/photo")->assertOk();

        // Update via POST with new photo & changed fields & class
        $newPhoto = UploadedFile::fake()->image('updated.jpg', 300, 360);
        $oldPhotoPath = $student->photo_path;

        $this->post("/api/v1/students/{$student->id}", [
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class4->id,
            'name' => 'SAKIB AL HASAN UPDATED',
            'father_occupation' => 'চাকরি',
            'mother_alt_phone' => '01677999888',
            'previous_result' => 'First Division',
            'photo' => $newPhoto,
        ])->assertOk()
            ->assertJsonPath('data.name', 'SAKIB AL HASAN UPDATED')
            ->assertJsonPath('data.father_occupation', 'চাকরি')
            ->assertJsonPath('data.active_enrollment.school_class_id', $this->class4->id);

        $student->refresh();
        $this->assertNotSame($oldPhotoPath, $student->photo_path);
        Storage::disk('local')->assertMissing($oldPhotoPath);
        Storage::disk('local')->assertExists((string) $student->photo_path);

        // PDF generation returns valid PDF binary
        $pdfRes = $this->get("/api/v1/students/{$student->id}/pdf")->assertOk();
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // Another student cannot access this student's PDF or photo
        $otherUser = User::factory()->create(['phone' => '01777999000']);
        $otherUser->assignRole('Student');
        Sanctum::actingAs($otherUser);

        $this->get("/api/v1/students/{$student->id}/pdf")->assertForbidden();
        $this->get("/api/v1/students/{$student->id}/photo")->assertForbidden();
        $this->getJson("/api/v1/students/{$student->id}/full-profile")->assertForbidden();
    }

    public function test_full_profile_aggregates_attendance_payments_results_and_other_records(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->admin);

        $createRes = $this->postJson('/api/v1/students', [
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'section_id' => $this->class3SectionA->id,
            'name' => 'TASFIA ISLAM',
            'name_bn' => 'তাসফিয়া ইসলাম',
            'father_name' => 'NURUL ISLAM',
            'father_name_bn' => 'নুরুল ইসলাম',
            'father_phone' => '01777555111',
            'mother_name' => 'SALMA BEGUM',
            'mother_name_bn' => 'সালমা বেগম',
        ])->assertCreated();

        $student = Student::query()->with('activeEnrollment')->findOrFail($createRes->json('data.id'));
        $enrollment = $student->activeEnrollment;

        // 1. Attendance record
        $presentStatus = AttendanceStatus::query()->firstOrCreate(
            ['code' => 'present'],
            ['name' => 'Present', 'name_bn' => 'উপস্থিত', 'counts_as_present' => true, 'is_active' => true]
        );
        StudentAttendance::create([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'section_id' => $this->class3SectionA->id,
            'enrollment_id' => $enrollment->id,
            'student_id' => $student->id,
            'attendance_date' => now()->toDateString(),
            'attendance_status_id' => $presentStatus->id,
            'status_code' => 'present',
            'marked_by' => $this->admin->id,
        ]);

        // 2. Invoice, Payment & Receipt
        $feeType = FeeType::query()->firstOrFail();
        $invoice = Invoice::create([
            'invoice_number' => 'INV-2026-99001',
            'student_id' => $student->id,
            'academic_session_id' => $this->session->id,
            'issue_date' => now()->toDateString(),
            'subtotal' => '500.00',
            'discount_total' => '0.00',
            'total_payable' => '500.00',
            'amount_paid' => '500.00',
            'balance_due' => '0.00',
            'status' => 'paid',
            'created_by' => $this->admin->id,
        ]);
        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'fee_type_id' => $feeType->id,
            'description' => 'Tuition Fee',
            'base_amount' => '500.00',
            'discount_amount' => '0.00',
            'payable_amount' => '500.00',
        ]);

        $method = PaymentMethod::query()->firstOrFail();
        $payment = Payment::create([
            'payment_reference' => 'PAY-2026-990001',
            'student_id' => $student->id,
            'payment_method_id' => $method->id,
            'amount' => '500.00',
            'paid_at' => now(),
            'status' => 'completed',
            'received_by' => $this->admin->id,
        ]);
        PaymentAllocation::create([
            'payment_id' => $payment->id,
            'invoice_id' => $invoice->id,
            'allocated_amount' => '500.00',
        ]);
        Receipt::create([
            'receipt_number' => 'RCP-2026-99001',
            'payment_id' => $payment->id,
            'student_id' => $student->id,
            'total_amount' => '500.00',
            'issued_at' => now(),
            'status' => 'issued',
            'issued_by' => $this->admin->id,
        ]);

        // 3. Exam Result
        $examType = ExamType::query()->firstOrFail();
        $subject = Subject::query()->firstOrFail();
        $exam = Exam::create([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'exam_type_id' => $examType->id,
            'name' => 'Half Yearly Test 2026',
            'status' => 'published',
        ]);
        $examSubject = ExamSubject::create([
            'exam_id' => $exam->id,
            'subject_id' => $subject->id,
            'full_marks' => 100,
            'pass_marks' => 33,
        ]);
        $examResult = ExamStudentResult::create([
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'exam_roll' => '1',
            'total_marks_obtained' => '88.00',
            'total_full_marks' => '100.00',
            'percentage' => '88.00',
            'gpa' => '5.00',
            'letter_grade' => 'A+',
            'result_status' => 'passed',
            'merit_position' => 1,
            'calculated_at' => now(),
        ]);
        ExamSubjectResult::create([
            'exam_student_result_id' => $examResult->id,
            'exam_subject_id' => $examSubject->id,
            'subject_id' => $subject->id,
            'marks_obtained' => '88.00',
            'full_marks' => '100.00',
            'percentage' => '88.00',
            'letter_grade' => 'A+',
            'grade_point' => '5.00',
            'is_passed' => true,
        ]);

        // 4. Homework, Library Issue, Certificate & Document
        $hw = Homework::create([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'section_id' => $this->class3SectionA->id,
            'subject_id' => $subject->id,
            'teacher_id' => $this->admin->id,
            'title' => 'Bangla Essay',
            'description' => 'Write essay.',
            'assigned_date' => now()->toDateString(),
            'due_date' => now()->addDays(2)->toDateString(),
            'is_published' => true,
        ]);
        HomeworkCompletion::create([
            'homework_id' => $hw->id,
            'student_id' => $student->id,
            'status' => 'completed',
            'teacher_feedback' => 'Well written',
        ]);

        $book = Book::create([
            'title' => 'Bangla Grammar',
            'author' => 'Dr. Shahidullah',
            'isbn_or_code' => 'LIB-TEST-99',
            'total_copies' => 3,
            'available_copies' => 2,
        ]);
        BookIssue::create([
            'book_id' => $book->id,
            'borrower_type' => 'student',
            'borrower_student_id' => $student->id,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => 'issued',
        ]);

        $tpl = CertificateTemplate::query()->firstOrFail();
        IssuedCertificate::create([
            'certificate_number' => 'CERT-2026-99001',
            'certificate_template_id' => $tpl->id,
            'student_id' => $student->id,
            'academic_session_id' => $this->session->id,
            'issue_date' => now()->toDateString(),
            'rendered_body' => 'Certificate body',
            'student_snapshot' => ['name' => $student->name],
            'status' => 'issued',
            'issued_by' => $this->admin->id,
        ]);

        $docRes = $this->post("/api/v1/students/{$student->id}/documents", [
            'title' => 'Birth Certificate Copy',
            'document_type' => 'birth_cert',
            'file' => UploadedFile::fake()->create('birth.pdf', 50, 'application/pdf'),
        ])->assertCreated();
        $docId = $docRes->json('data.id');

        // Verify full-profile endpoint aggregates all sections accurately
        $fullRes = $this->getJson("/api/v1/students/{$student->id}/full-profile")->assertOk();

        $fullRes->assertJsonPath('data.student.name', 'TASFIA ISLAM')
            ->assertJsonPath('data.attendance.summary.total_days', 1)
            ->assertJsonPath('data.attendance.summary.counted_present', 1)
            ->assertJsonPath('data.finance.summary.total_paid', '500.00')
            ->assertJsonPath('data.finance.invoices.0.invoice_number', 'INV-2026-99001')
            ->assertJsonPath('data.finance.payments.0.receipt.receipt_number', 'RCP-2026-99001')
            ->assertJsonPath('data.results.0.letter_grade', 'A+')
            ->assertJsonPath('data.homework.0.completions.0.status', 'completed')
            ->assertJsonPath('data.library_issues.0.book.title', 'Bangla Grammar')
            ->assertJsonPath('data.certificates.0.certificate_number', 'CERT-2026-99001')
            ->assertJsonPath('data.documents.0.title', 'Birth Certificate Copy');

        // Document download endpoint works
        $this->get("/api/v1/students/{$student->id}/documents/{$docId}/download")->assertOk();
    }

    public function test_admission_approval_copies_full_form_fields_to_student(): void
    {
        $admissionService = app(AdmissionService::class);
        $application = $admissionService->submitApplication([
            'academic_session_id' => $this->session->id,
            'requested_class_id' => $this->class3->id,
            'student_name' => 'FARHAN SADIK',
            'student_name_bn' => 'ফারহান সাদিক',
            'date_of_birth' => '2016-02-10',
            'gender' => 'male',
            'guardian_name' => 'MD. HARUN',
            'guardian_relationship' => 'father',
            'guardian_phone' => '01777888999',
            'address' => 'পান্ডুল, উলিপুর, কুড়িগ্রাম',
            'previous_school' => 'উলিপুর প্রাথমিক বিদ্যালয়',
            'declaration_accepted' => true,
            'extra_data' => [
                'birth_registration_no' => '20165554443332221',
                'father_name_bn' => 'মোঃ হারুন',
                'father_name' => 'MD. HARUN',
                'father_occupation' => 'শিক্ষক',
                'father_nid' => '1980111222333',
                'father_phone' => '01777888999',
                'father_alt_phone' => '01877888999',
                'father_village' => 'পান্ডুল',
                'father_post_office' => 'পান্ডুল',
                'father_upazila' => 'উলিপুর',
                'father_district' => 'কুড়িগ্রাম',
                'mother_name_bn' => 'মোছাঃ নাজমা',
                'mother_name' => 'MOST. NAJMA',
                'previous_result' => 'GPA 5.00',
                'tc_number_date' => 'TC-12 / 2026-01-04',
            ],
        ]);

        $approved = $admissionService->approve($application, ['section_id' => $this->class3SectionA->id], $this->admin);
        /** @var Student $student */
        $student = $approved['student'];

        $this->assertSame($application->application_no, $student->form_number);
        $this->assertSame('মোঃ হারুন', $student->father_name_bn);
        $this->assertSame('MD. HARUN', $student->father_name);
        $this->assertSame('শিক্ষক', $student->father_occupation);
        $this->assertSame('উলিপুর', $student->father_upazila);
        $this->assertSame('মোছাঃ নাজমা', $student->mother_name_bn);
        $this->assertSame('TC-12 / 2026-01-04', $student->tc_number_date);
    }
}
