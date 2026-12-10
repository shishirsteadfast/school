<?php

namespace Tests\Feature;

use App\Domains\Admission\Services\AdmissionService;
use App\Domains\Attendance\Services\AttendanceService;
use App\Domains\Fee\Services\InvoiceAndPaymentService;
use App\Domains\Student\Services\StudentService;
use App\Models\AcademicSession;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\ClassRoutine;
use App\Models\ContactMessage;
use App\Models\FeeType;
use App\Models\PaymentMethod;
use App\Models\RoutineEntry;
use App\Models\RoutinePeriod;
use App\Models\SchoolClass;
use App\Models\SchoolDay;
use App\Models\Subject;
use App\Models\TeacherProfile;
use App\Models\User;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\AttendanceAndRoutineSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminDashboardMetricsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicSession $session;

    private SchoolClass $class6;

    private SchoolClass $class7;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            SchoolSettingsSeeder::class,
            AcademicBaselineSeeder::class,
            AttendanceAndRoutineSeeder::class,
        ]);

        $this->admin = User::factory()->create(['phone' => '01899000001']);
        $this->admin->assignRole('School Admin');

        $this->session = AcademicSession::query()->where('is_current', true)->firstOrFail();
        $this->class6 = SchoolClass::query()->where('code', 'C6')->firstOrFail();
        $this->class7 = SchoolClass::query()->where('code', 'C7')->firstOrFail();
    }

    public function test_admin_dashboard_returns_attendance_teacher_arrivals_payments_and_queues(): void
    {
        $studentService = app(StudentService::class);
        $attendanceService = app(AttendanceService::class);
        $invoiceService = app(InvoiceAndPaymentService::class);
        $admissionService = app(AdmissionService::class);

        $s1 = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'name' => 'Present Student',
            'guardian_name' => 'G1',
            'guardian_phone' => '01899000101',
        ], $this->admin);

        $s2 = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'name' => 'Absent Student',
            'guardian_name' => 'G2',
            'guardian_phone' => '01899000102',
        ], $this->admin);

        $s3 = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class7->id,
            'name' => 'Unmarked Class7 Student',
            'guardian_name' => 'G3',
            'guardian_phone' => '01899000103',
        ], $this->admin);

        $today = now()->toDateString();

        // Mark Class 6 attendance (1 present, 1 absent); Class 7 stays unmarked
        $attendanceService->markBulkStudentAttendance(
            sessionId: $this->session->id,
            classId: $this->class6->id,
            sectionId: null,
            date: $today,
            entries: [
                ['student_id' => $s1->id, 'status_code' => 'present'],
                ['student_id' => $s2->id, 'status_code' => 'absent', 'remarks' => 'Fever'],
            ],
            actor: $this->admin,
        );

        // Create 3 teachers: 1 arrived, 1 marked absent, 1 not checked in yet
        $arrivedTeacher = User::factory()->create(['name' => 'Arrived Teacher', 'phone' => '01899000201']);
        $arrivedTeacher->assignRole('Teacher');
        TeacherProfile::create(['user_id' => $arrivedTeacher->id, 'employee_code' => 'EMP-1', 'designation' => 'Senior Teacher', 'is_active' => true]);

        $absentTeacher = User::factory()->create(['name' => 'Absent Teacher', 'phone' => '01899000202']);
        $absentTeacher->assignRole('Teacher');
        TeacherProfile::create(['user_id' => $absentTeacher->id, 'employee_code' => 'EMP-2', 'designation' => 'Math Teacher', 'is_active' => true]);

        $unmarkedTeacher = User::factory()->create(['name' => 'Unmarked Teacher', 'phone' => '01899000203']);
        $unmarkedTeacher->assignRole('Teacher');
        TeacherProfile::create(['user_id' => $unmarkedTeacher->id, 'employee_code' => 'EMP-3', 'designation' => 'Science Teacher', 'is_active' => true]);

        $attendanceService->markStaffAttendance($today, [
            ['user_id' => $arrivedTeacher->id, 'status_code' => 'present', 'check_in_time' => '09:45'],
            ['user_id' => $absentTeacher->id, 'status_code' => 'absent', 'remarks' => 'Sick leave'],
        ], $this->admin);

        // Schedule a routine period today for the unmarked teacher
        $todaySchoolDay = SchoolDay::query()->where('day_of_week', now()->dayOfWeek)->firstOrFail();
        $period1 = RoutinePeriod::query()->where('period_number', 1)->firstOrFail();
        $math = Subject::query()->where('code', 'MATH')->firstOrFail();
        $routine = ClassRoutine::create([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'title' => 'Class 6 Routine',
            'is_published' => true,
            'is_active' => true,
        ]);
        RoutineEntry::create([
            'class_routine_id' => $routine->id,
            'school_day_id' => $todaySchoolDay->id,
            'routine_period_id' => $period1->id,
            'subject_id' => $math->id,
            'teacher_id' => $unmarkedTeacher->id,
        ]);

        // Payment today + overdue due invoice
        $cash = PaymentMethod::create(['name' => 'Cash', 'code' => 'CASH', 'is_default' => true, 'is_active' => true]);
        $tuition = FeeType::create([
            'name' => 'Tuition',
            'code' => 'TUIT',
            'category' => 'tuition',
            'collection_frequency' => 'monthly',
            'default_amount' => 500,
            'is_active' => true,
        ]);

        $paidInvoice = $invoiceService->generateInvoice(
            $s1,
            ['academic_session_id' => $this->session->id, 'issue_date' => $today],
            [['fee_type_id' => $tuition->id, 'amount' => 500]],
            $this->admin,
        );
        $invoiceService->recordPayment(
            $s1,
            ['payment_method_id' => $cash->id, 'amount' => 500, 'paid_at' => now()],
            [['invoice_id' => $paidInvoice->id, 'amount' => 500]],
            $this->admin,
        );

        $invoiceService->generateInvoice(
            $s2,
            [
                'academic_session_id' => $this->session->id,
                'issue_date' => now()->subDays(10)->toDateString(),
                'due_date' => now()->subDays(2)->toDateString(),
            ],
            [['fee_type_id' => $tuition->id, 'amount' => 800]],
            $this->admin,
        );

        // Admission applications: 1 submitted + 1 under_review
        $app1 = $admissionService->submitApplication([
            'academic_session_id' => $this->session->id,
            'requested_class_id' => $this->class6->id,
            'student_name' => 'Applicant One',
            'guardian_name' => 'Guardian One',
            'guardian_phone' => '01899000401',
            'declaration_accepted' => true,
        ]);
        $app2 = $admissionService->submitApplication([
            'academic_session_id' => $this->session->id,
            'requested_class_id' => $this->class6->id,
            'student_name' => 'Applicant Two',
            'guardian_name' => 'Guardian Two',
            'guardian_phone' => '01899000402',
            'declaration_accepted' => true,
        ]);
        $admissionService->markUnderReview($app2, 'Checking docs', $this->admin);
        $this->assertSame('submitted', $app1->status);

        // Overdue book & unread contact message
        $book = Book::create([
            'title' => 'Bangla Grammar',
            'author' => 'Board',
            'isbn_or_code' => 'BK-901',
            'total_copies' => 5,
            'available_copies' => 4,
            'is_active' => true,
        ]);
        BookIssue::create([
            'book_id' => $book->id,
            'borrower_type' => 'student',
            'borrower_student_id' => $s3->id,
            'issue_date' => now()->subDays(14)->toDateString(),
            'due_date' => now()->subDays(1)->toDateString(),
            'status' => 'issued',
        ]);
        ContactMessage::create([
            'name' => 'Parent Inquiry',
            'phone' => '01899000501',
            'subject' => 'Bus Route',
            'message' => 'Any school transport available?',
            'status' => 'new',
        ]);

        Sanctum::actingAs($this->admin);

        $res = $this->getJson('/api/v1/dashboard')->assertOk();

        $res->assertJsonPath('data.admin_metrics.active_students', 3)
            ->assertJsonPath('data.admin_metrics.pending_admissions', 2)
            ->assertJsonPath('data.admin_metrics.admissions_breakdown.submitted', 1)
            ->assertJsonPath('data.admin_metrics.admissions_breakdown.under_review', 1)
            ->assertJsonPath('data.admin_metrics.today_attendance.present', 1)
            ->assertJsonPath('data.admin_metrics.today_attendance.absent', 1)
            ->assertJsonPath('data.admin_metrics.today_attendance.unmarked', 1)
            ->assertJsonPath('data.admin_metrics.today_attendance.total', 2)
            ->assertJsonPath('data.admin_metrics.today_attendance.attendance_rate', 50)
            ->assertJsonPath('data.admin_metrics.teacher_attendance.total', 3)
            ->assertJsonPath('data.admin_metrics.teacher_attendance.arrived', 1)
            ->assertJsonPath('data.admin_metrics.teacher_attendance.absent', 1)
            ->assertJsonPath('data.admin_metrics.teacher_attendance.unmarked', 1)
            ->assertJsonPath('data.admin_metrics.teacher_attendance.not_arrived_count', 2)
            ->assertJsonPath('data.admin_metrics.finance.today_collected', '500.00')
            ->assertJsonPath('data.admin_metrics.finance.today_payment_count', 1)
            ->assertJsonPath('data.admin_metrics.finance.month_collected', '500.00')
            ->assertJsonPath('data.admin_metrics.finance.total_outstanding_due', '800.00')
            ->assertJsonPath('data.admin_metrics.finance.overdue_due_amount', '800.00')
            ->assertJsonPath('data.admin_metrics.finance.overdue_invoice_count', 1)
            ->assertJsonPath('data.admin_metrics.operational_alerts.overdue_library_books', 1)
            ->assertJsonPath('data.admin_metrics.operational_alerts.unread_contact_messages', 1)
            ->assertJsonCount(6, 'data.admin_metrics.monthly_collection_series');

        $notArrived = collect($res->json('data.admin_metrics.teacher_attendance.not_arrived_list'));
        $this->assertTrue($notArrived->contains(fn (array $t): bool => $t['name'] === 'Absent Teacher' && $t['status'] === 'absent'));
        $this->assertTrue($notArrived->contains(fn (array $t): bool => $t['name'] === 'Unmarked Teacher' && $t['status'] === 'unmarked' && $t['scheduled_periods_today'] === 1));

        $arrived = collect($res->json('data.admin_metrics.teacher_attendance.arrived_list'));
        $this->assertTrue($arrived->contains(fn (array $t): bool => $t['name'] === 'Arrived Teacher' && $t['check_in_time'] === '09:45'));
    }

    public function test_office_staff_dashboard_omits_financial_metrics(): void
    {
        $office = User::factory()->create(['phone' => '01899000901']);
        $office->assignRole('Office Staff');

        Sanctum::actingAs($office);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.admin_metrics.capabilities.can_view_finance', false)
            ->assertJsonPath('data.admin_metrics.capabilities.can_view_admissions', true)
            ->assertJsonPath('data.admin_metrics.finance', null);
    }
}
