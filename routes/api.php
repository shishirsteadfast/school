<?php

use App\Http\Controllers\Api\V1\AcademicSessionController;
use App\Http\Controllers\Api\V1\AdmissionController;
use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CertificateController;
use App\Http\Controllers\Api\V1\CmsController;
use App\Http\Controllers\Api\V1\ExamConfigurationController;
use App\Http\Controllers\Api\V1\ExamResultController;
use App\Http\Controllers\Api\V1\FeeConfigurationController;
use App\Http\Controllers\Api\V1\FeeSchemeController;
use App\Http\Controllers\Api\V1\FinancialReportController;
use App\Http\Controllers\Api\V1\GeneralReportsController;
use App\Http\Controllers\Api\V1\GuardianController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\HomeworkController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\LibraryController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PortalController;
use App\Http\Controllers\Api\V1\PromotionController;
use App\Http\Controllers\Api\V1\PublicWebsiteController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\RoutineAndCalendarController;
use App\Http\Controllers\Api\V1\SchoolClassController;
use App\Http\Controllers\Api\V1\SchoolSettingsController;
use App\Http\Controllers\Api\V1\SectionController;
use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Controllers\Api\V1\SubjectController;
use App\Http\Controllers\Api\V1\TeacherController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/health', HealthController::class)->name('health');
    Route::get('/public/settings', [SchoolSettingsController::class, 'publicIndex'])->name('public.settings');
    Route::get('/public/admissions/config', [AdmissionController::class, 'publicFormConfig'])->name('public.admissions.config');
    Route::post('/public/admissions/apply', [AdmissionController::class, 'submit'])->middleware('throttle:public-forms')->name('public.admissions.apply');
    Route::get('/public/results/exams', [ExamResultController::class, 'publicExams'])->name('public.results.exams');
    Route::post('/public/results/search', [ExamResultController::class, 'publicSearch'])->middleware('throttle:public-forms')->name('public.results.search');
    Route::get('/public/home', [PublicWebsiteController::class, 'home'])->name('public.home');
    Route::get('/public/pages/{slug}', [PublicWebsiteController::class, 'page'])->name('public.page');
    Route::get('/public/teachers', [PublicWebsiteController::class, 'teachers'])->name('public.teachers');
    Route::get('/public/academics', [PublicWebsiteController::class, 'academics'])->name('public.academics');
    Route::get('/public/routines', [PublicWebsiteController::class, 'routines'])->name('public.routines');
    Route::get('/public/routines/{classRoutine}/pdf', [PublicWebsiteController::class, 'routinePdf'])->name('public.routines.pdf');
    Route::get('/public/notices', [PublicWebsiteController::class, 'notices'])->name('public.notices');
    Route::get('/public/notices/{notice}', [PublicWebsiteController::class, 'noticeShow'])->name('public.notices.show');
    Route::get('/public/gallery', [PublicWebsiteController::class, 'gallery'])->name('public.gallery');
    Route::get('/public/downloads', [PublicWebsiteController::class, 'downloads'])->name('public.downloads');
    Route::get('/public/events', [PublicWebsiteController::class, 'events'])->name('public.events');
    Route::post('/public/contact', [PublicWebsiteController::class, 'contact'])->middleware('throttle:public-forms')->name('public.contact');

    // Authentication (public with rate limiting)
    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');
        Route::post('/token', [AuthController::class, 'token'])->middleware('throttle:login')->name('token');
        Route::post('/password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:login')->name('password.reset');

        Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
            Route::get('/me', [AuthController::class, 'me'])->name('me');
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
            Route::post('/password/change', [AuthController::class, 'changePassword'])->name('password.change');
            Route::post('/password/reset-token', [AuthController::class, 'issueResetToken'])
                ->middleware('permission:users.update')
                ->name('password.reset-token');
        });
    });

    // Protected ERP Endpoints
    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        // Users
        Route::get('/users', [UserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->middleware('permission:users.create')->name('users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::put('/users/{user}', [UserController::class, 'update'])->middleware('permission:users.update')->name('users.update');
        Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])->middleware('permission:users.deactivate')->name('users.status');
        Route::post('/users/{user}/reset-temporary-password', [UserController::class, 'resetTemporaryPassword'])->middleware('permission:users.update')->name('users.temp-password');

        // Roles & Permissions
        Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:roles.view')->name('roles.index');
        Route::get('/permissions', [RoleController::class, 'permissions'])->middleware('permission:roles.view')->name('permissions.index');
        Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:roles.manage')->name('roles.store');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->middleware('permission:roles.manage')->name('roles.update');

        // Audit Logs
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit_logs.view')->name('audit-logs.index');

        // School Settings
        Route::get('/settings', [SchoolSettingsController::class, 'index'])->middleware('permission:settings.manage')->name('settings.index');
        Route::put('/settings', [SchoolSettingsController::class, 'update'])->middleware('permission:settings.manage')->name('settings.update');
        Route::post('/settings/branding', [SchoolSettingsController::class, 'uploadBranding'])->middleware('permission:settings.manage')->name('settings.branding');

        // Academic Sessions
        Route::get('/academic-sessions', [AcademicSessionController::class, 'index'])->middleware('permission:sessions.view')->name('sessions.index');
        Route::post('/academic-sessions', [AcademicSessionController::class, 'store'])->middleware('permission:sessions.manage')->name('sessions.store');
        Route::put('/academic-sessions/{academicSession}', [AcademicSessionController::class, 'update'])->middleware('permission:sessions.manage')->name('sessions.update');
        Route::post('/academic-sessions/{academicSession}/activate', [AcademicSessionController::class, 'activate'])->middleware('permission:sessions.manage')->name('sessions.activate');
        Route::post('/academic-sessions/{academicSession}/close', [AcademicSessionController::class, 'close'])->middleware('permission:sessions.manage')->name('sessions.close');

        // Dynamic Classes
        Route::get('/classes', [SchoolClassController::class, 'index'])->middleware('permission:classes.view')->name('classes.index');
        Route::post('/classes', [SchoolClassController::class, 'store'])->middleware('permission:classes.manage')->name('classes.store');
        Route::post('/classes/reorder', [SchoolClassController::class, 'reorder'])->middleware('permission:classes.manage')->name('classes.reorder');
        Route::put('/classes/{schoolClass}', [SchoolClassController::class, 'update'])->middleware('permission:classes.manage')->name('classes.update');
        Route::patch('/classes/{schoolClass}/status', [SchoolClassController::class, 'toggleStatus'])->middleware('permission:classes.manage')->name('classes.status');

        // Sections
        Route::get('/sections', [SectionController::class, 'index'])->middleware('permission:sections.view')->name('sections.index');
        Route::post('/sections', [SectionController::class, 'store'])->middleware('permission:sections.manage')->name('sections.store');
        Route::put('/sections/{section}', [SectionController::class, 'update'])->middleware('permission:sections.manage')->name('sections.update');

        // Subjects & Class Subjects
        Route::get('/subjects', [SubjectController::class, 'index'])->middleware('permission:subjects.view')->name('subjects.index');
        Route::post('/subjects', [SubjectController::class, 'store'])->middleware('permission:subjects.manage')->name('subjects.store');
        Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->middleware('permission:subjects.manage')->name('subjects.update');
        Route::get('/class-subjects', [SubjectController::class, 'classSubjects'])->middleware('permission:subjects.view')->name('class-subjects.index');
        Route::post('/class-subjects', [SubjectController::class, 'assignClassSubject'])->middleware('permission:subjects.manage')->name('class-subjects.assign');
        Route::patch('/class-subjects/{classSubject}/status', [SubjectController::class, 'toggleClassSubject'])->middleware('permission:subjects.manage')->name('class-subjects.status');

        // Teachers & Assignments
        Route::get('/teachers', [TeacherController::class, 'index'])->middleware('permission:teachers.view')->name('teachers.index');
        Route::put('/teachers/{teacher}/profile', [TeacherController::class, 'upsertProfile'])->middleware('permission:teachers.manage')->name('teachers.profile');
        Route::get('/teacher-assignments', [TeacherController::class, 'assignments'])->middleware('permission:teachers.view')->name('teacher-assignments.index');
        Route::post('/teacher-assignments', [TeacherController::class, 'assign'])->middleware('permission:teachers.manage')->name('teacher-assignments.assign');
        Route::patch('/teacher-assignments/{teacherAssignment}/status', [TeacherController::class, 'toggleAssignment'])->middleware('permission:teachers.manage')->name('teacher-assignments.status');

        // Admissions
        Route::get('/admissions', [AdmissionController::class, 'index'])->middleware('permission:admissions.view')->name('admissions.index');
        Route::get('/admissions/{admissionApplication}', [AdmissionController::class, 'show'])->middleware('permission:admissions.view')->name('admissions.show');
        Route::get('/admissions/{admissionApplication}/pdf', [AdmissionController::class, 'pdf'])->middleware('permission:admissions.view')->name('admissions.pdf');
        Route::post('/admissions/{admissionApplication}/review', [AdmissionController::class, 'review'])->middleware('permission:admissions.review')->name('admissions.review');
        Route::post('/admissions/{admissionApplication}/approve', [AdmissionController::class, 'approve'])->middleware('permission:admissions.approve')->name('admissions.approve');
        Route::post('/admissions/{admissionApplication}/reject', [AdmissionController::class, 'reject'])->middleware('permission:admissions.reject')->name('admissions.reject');

        // Students & Enrollments
        Route::get('/students', [StudentController::class, 'index'])->middleware('permission:students.view')->name('students.index');
        Route::post('/students', [StudentController::class, 'store'])->middleware('permission:students.create')->name('students.store');
        Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show');
        Route::get('/students/{student}/full-profile', [StudentController::class, 'fullProfile'])->name('students.full-profile');
        Route::get('/students/{student}/photo', [StudentController::class, 'photo'])->name('students.photo');
        Route::get('/students/{student}/pdf', [StudentController::class, 'pdf'])->name('students.pdf');
        Route::put('/students/{student}', [StudentController::class, 'update'])->middleware('permission:students.update')->name('students.update');
        Route::post('/students/{student}', [StudentController::class, 'update'])->middleware('permission:students.update')->name('students.update-post');
        Route::post('/students/{student}/status', [StudentController::class, 'transitionStatus'])->middleware('permission:students.transfer')->name('students.status');
        Route::post('/students/{student}/enrollments', [StudentController::class, 'enroll'])->middleware('permission:students.update')->name('students.enroll');
        Route::post('/students/{student}/guardians', [StudentController::class, 'linkGuardian'])->middleware('permission:guardians.manage')->name('students.guardians.link');
        Route::patch('/students/{student}/guardians/{guardian}/verify', [StudentController::class, 'verifyGuardian'])->middleware('permission:guardians.manage')->name('students.guardians.verify');
        Route::post('/students/{student}/documents', [StudentController::class, 'uploadDocument'])->middleware('permission:students.update')->name('students.documents.upload');
        Route::get('/students/{student}/documents/{document}/download', [StudentController::class, 'downloadDocument'])->name('students.documents.download');

        // Guardians
        Route::get('/guardians', [GuardianController::class, 'index'])->middleware('permission:guardians.view')->name('guardians.index');
        Route::get('/guardians/{guardian}', [GuardianController::class, 'show'])->name('guardians.show');

        // Fees & Accounting (Manual Cash Only)
        Route::get('/payment-methods', [FeeConfigurationController::class, 'paymentMethods'])->middleware('permission:fees.view')->name('payment-methods.index');
        Route::put('/payment-methods/{paymentMethod}', [FeeConfigurationController::class, 'updatePaymentMethod'])->middleware('permission:fees.configure')->name('payment-methods.update');

        Route::get('/fee-types', [FeeConfigurationController::class, 'feeTypes'])->middleware('permission:fees.view')->name('fee-types.index');
        Route::post('/fee-types', [FeeConfigurationController::class, 'storeFeeType'])->middleware('permission:fees.configure')->name('fee-types.store');
        Route::put('/fee-types/{feeType}', [FeeConfigurationController::class, 'updateFeeType'])->middleware('permission:fees.configure')->name('fee-types.update');

        Route::get('/fee-structures', [FeeConfigurationController::class, 'feeStructures'])->middleware('permission:fees.view')->name('fee-structures.index');
        Route::post('/fee-structures', [FeeConfigurationController::class, 'storeFeeStructure'])->middleware('permission:fees.configure')->name('fee-structures.store');

        Route::post('/fee-assignments', [FeeConfigurationController::class, 'assignFees'])->middleware('permission:fees.assign')->name('fee-assignments.store');
        Route::get('/fee-assignments', [FeeConfigurationController::class, 'studentFeeAssignments'])->middleware('permission:fees.view')->name('fee-assignments.index');

        Route::get('/fee-schemes', [FeeSchemeController::class, 'index'])->middleware('permission:fees.view')->name('fee-schemes.index');
        Route::post('/fee-schemes', [FeeSchemeController::class, 'store'])->middleware('permission:fees.configure')->name('fee-schemes.store');
        Route::put('/fee-schemes/{feeScheme}', [FeeSchemeController::class, 'update'])->middleware('permission:fees.configure')->name('fee-schemes.update');
        Route::get('/students/{student}/fee-schemes', [FeeSchemeController::class, 'studentSchemes'])->middleware('permission:fees.view')->name('students.fee-schemes.index');
        Route::post('/students/{student}/fee-schemes', [FeeSchemeController::class, 'assignToStudent'])->middleware('permission:fees.assign')->name('students.fee-schemes.assign');
        Route::post('/student-fee-schemes/{studentFeeScheme}/revoke', [FeeSchemeController::class, 'revokeStudentScheme'])->middleware('permission:fees.assign')->name('student-fee-schemes.revoke');

        // Invoices
        Route::get('/invoices', [InvoiceController::class, 'index'])->middleware('permission:invoices.view')->name('invoices.index');
        Route::post('/invoices', [InvoiceController::class, 'store'])->middleware('permission:invoices.create')->name('invoices.store');
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::post('/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->middleware('permission:invoices.cancel')->name('invoices.cancel');
        Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');

        // Cash Payments & Receipts
        Route::get('/payments', [PaymentController::class, 'index'])->middleware('permission:payments.view')->name('payments.index');
        Route::post('/payments', [PaymentController::class, 'store'])->middleware('permission:payments.collect')->name('payments.store');
        Route::post('/payments/{payment}/reverse', [PaymentController::class, 'reverse'])->middleware('permission:payments.reverse')->name('payments.reverse');
        Route::get('/receipts/{receipt}', [PaymentController::class, 'receiptShow'])->name('receipts.show');
        Route::get('/receipts/{receipt}/pdf', [PaymentController::class, 'receiptPdf'])->name('receipts.pdf');

        // Financial Reports
        Route::prefix('reports/finance')->middleware('permission:reports.view')->name('reports.finance.')->group(function (): void {
            Route::get('/collection', [FinancialReportController::class, 'collection'])->name('collection');
            Route::get('/monthly', [FinancialReportController::class, 'monthly'])->name('monthly');
            Route::get('/class-wise', [FinancialReportController::class, 'classWise'])->name('class-wise');
            Route::get('/fee-types', [FinancialReportController::class, 'feeTypes'])->name('fee-types');
            Route::get('/students/{studentId}/history', [FinancialReportController::class, 'studentHistory'])->name('student-history');
            Route::get('/due', [FinancialReportController::class, 'due'])->name('due');
            Route::get('/discounts', [FinancialReportController::class, 'discounts'])->name('discounts');
            Route::get('/cashiers', [FinancialReportController::class, 'cashiers'])->name('cashiers');
            Route::get('/cancelled-reversed', [FinancialReportController::class, 'cancelledReversed'])->name('cancelled-reversed');
        });

        // Attendance
        Route::get('/attendance/statuses', [AttendanceController::class, 'statuses'])->middleware('permission:attendance.view')->name('attendance.statuses');
        Route::post('/attendance/statuses', [AttendanceController::class, 'storeStatus'])->middleware('permission:attendance.manage')->name('attendance.statuses.store');
        Route::get('/attendance/students', [AttendanceController::class, 'studentIndex'])->middleware('permission:attendance.view')->name('attendance.students.index');
        Route::post('/attendance/students', [AttendanceController::class, 'markStudents'])->middleware('permission:attendance.manage')->name('attendance.students.mark');
        Route::post('/attendance/students/{studentAttendance}/correct', [AttendanceController::class, 'correctStudent'])->middleware('permission:attendance.correct')->name('attendance.students.correct');
        Route::get('/students/{student}/attendance-summary', [AttendanceController::class, 'studentSummary'])->name('students.attendance-summary');

        Route::get('/attendance/staff', [AttendanceController::class, 'staffIndex'])->middleware('permission:attendance.view')->name('attendance.staff.index');
        Route::post('/attendance/staff', [AttendanceController::class, 'markStaff'])->middleware('permission:attendance.manage')->name('attendance.staff.mark');
        Route::post('/attendance/staff/{staffAttendance}/correct', [AttendanceController::class, 'correctStaff'])->middleware('permission:attendance.correct')->name('attendance.staff.correct');

        // Class Routine & Academic Calendar
        Route::get('/school-days', [RoutineAndCalendarController::class, 'days'])->middleware('permission:routines.view')->name('school-days.index');
        Route::put('/school-days/{schoolDay}', [RoutineAndCalendarController::class, 'updateDay'])->middleware('permission:routines.manage')->name('school-days.update');
        Route::get('/routine-periods', [RoutineAndCalendarController::class, 'periods'])->middleware('permission:routines.view')->name('routine-periods.index');
        Route::post('/routine-periods', [RoutineAndCalendarController::class, 'storePeriod'])->middleware('permission:routines.manage')->name('routine-periods.store');
        Route::get('/routines', [RoutineAndCalendarController::class, 'routines'])->middleware('permission:routines.view')->name('routines.index');
        Route::post('/routines', [RoutineAndCalendarController::class, 'storeRoutine'])->middleware('permission:routines.manage')->name('routines.store');
        Route::post('/routines/{classRoutine}/entries', [RoutineAndCalendarController::class, 'upsertEntry'])->middleware('permission:routines.manage')->name('routines.entries.upsert');
        Route::post('/routines/{classRoutine}/publish', [RoutineAndCalendarController::class, 'publishRoutine'])->middleware('permission:routines.manage')->name('routines.publish');
        Route::get('/routines/teacher', [RoutineAndCalendarController::class, 'teacherRoutine'])->middleware('permission:routines.view')->name('routines.teacher');
        Route::get('/routines/{classRoutine}/pdf', [RoutineAndCalendarController::class, 'routinePdf'])->middleware('permission:routines.view')->name('routines.pdf');

        Route::get('/academic-events', [RoutineAndCalendarController::class, 'events'])->name('academic-events.index');
        Route::post('/academic-events', [RoutineAndCalendarController::class, 'storeEvent'])->middleware('permission:events.manage')->name('academic-events.store');

        // Examinations & Dynamic Result Engine
        Route::get('/exam-types', [ExamConfigurationController::class, 'examTypes'])->name('exam-types.index');
        Route::post('/exam-types', [ExamConfigurationController::class, 'storeExamType'])->middleware('permission:exams.manage')->name('exam-types.store');
        Route::get('/grading-scales', [ExamConfigurationController::class, 'gradingScales'])->name('grading-scales.index');
        Route::post('/grading-scales', [ExamConfigurationController::class, 'storeGradingScale'])->middleware('permission:exams.manage')->name('grading-scales.store');

        Route::get('/exams', [ExamConfigurationController::class, 'index'])->name('exams.index');
        Route::post('/exams', [ExamConfigurationController::class, 'store'])->middleware('permission:exams.manage')->name('exams.store');
        Route::post('/exams/{exam}/subjects', [ExamConfigurationController::class, 'configureSubject'])->middleware('permission:exams.manage')->name('exams.subjects.configure');

        Route::get('/exam-subjects/{examSubject}/marks', [ExamResultController::class, 'marksIndex'])->middleware('permission:marks.enter')->name('exam-subjects.marks.index');
        Route::post('/exam-subjects/{examSubject}/marks', [ExamResultController::class, 'enterMarks'])->middleware('permission:marks.enter')->name('exam-subjects.marks.enter');
        Route::post('/exam-subjects/{examSubject}/submit', [ExamResultController::class, 'submitMarks'])->middleware('permission:marks.enter')->name('exam-subjects.marks.submit');
        Route::post('/exam-subjects/{examSubject}/verify', [ExamResultController::class, 'verifyMarks'])->middleware('permission:marks.verify')->name('exam-subjects.marks.verify');

        Route::post('/exams/{exam}/calculate', [ExamResultController::class, 'calculate'])->middleware('permission:results.calculate')->name('exams.calculate');
        Route::post('/exams/{exam}/approve', [ExamResultController::class, 'approve'])->middleware('permission:results.approve')->name('exams.approve');
        Route::post('/exams/{exam}/publish', [ExamResultController::class, 'publish'])->middleware('permission:results.publish')->name('exams.publish');
        Route::post('/exams/{exam}/unpublish', [ExamResultController::class, 'unpublish'])->middleware('permission:results.unpublish')->name('exams.unpublish');

        Route::get('/exams/{exam}/results', [ExamResultController::class, 'results'])->middleware('permission:reports.view')->name('exams.results');
        Route::get('/exams/{exam}/tabulation/pdf', [ExamResultController::class, 'tabulationPdf'])->middleware('permission:reports.view')->name('exams.tabulation.pdf');
        Route::get('/exams/{exam}/students/{student}/marksheet', [ExamResultController::class, 'studentMarksheet'])->name('exams.marksheet');
        Route::get('/exams/{exam}/students/{student}/marksheet/pdf', [ExamResultController::class, 'marksheetPdf'])->name('exams.marksheet.pdf');

        // Student Promotion & Graduation
        Route::get('/promotions/rules', [PromotionController::class, 'rules'])->middleware('permission:promotion.configure|promotion.execute|reports.view')->name('promotions.rules');
        Route::post('/promotions/rules', [PromotionController::class, 'storeRule'])->middleware('permission:promotion.configure')->name('promotions.rules.store');
        Route::post('/promotions/preview', [PromotionController::class, 'preview'])->middleware('permission:promotion.configure|promotion.execute')->name('promotions.preview');
        Route::post('/promotions/execute', [PromotionController::class, 'execute'])->middleware('permission:promotion.execute')->name('promotions.execute');
        Route::get('/promotions/history', [PromotionController::class, 'history'])->middleware('permission:promotion.configure|promotion.execute|reports.view')->name('promotions.history');

        // Dashboard & Role-Scoped Portals
        Route::get('/dashboard', [PortalController::class, 'dashboard'])->middleware('permission:dashboard.view')->name('portal.dashboard');
        Route::get('/portal/teacher', [PortalController::class, 'teacher'])->name('portal.teacher');
        Route::get('/portal/student', [PortalController::class, 'student'])->name('portal.student');
        Route::get('/portal/guardian/children', [PortalController::class, 'guardianChildren'])->name('portal.guardian.children');
        Route::get('/portal/guardian/children/{student}', [PortalController::class, 'guardianChild'])->name('portal.guardian.child');

        // CMS & Website Content Management
        Route::prefix('cms')->name('cms.')->group(function (): void {
            Route::get('/notices', [CmsController::class, 'notices'])->middleware('permission:notices.manage')->name('notices.index');
            Route::post('/notices', [CmsController::class, 'storeNotice'])->middleware('permission:notices.manage')->name('notices.store');
            Route::put('/notices/{notice}', [CmsController::class, 'updateNotice'])->middleware('permission:notices.manage')->name('notices.update');

            Route::get('/gallery', [CmsController::class, 'albums'])->middleware('permission:gallery.manage')->name('gallery.index');
            Route::post('/gallery', [CmsController::class, 'storeAlbum'])->middleware('permission:gallery.manage')->name('gallery.store');
            Route::post('/gallery/{album}/images', [CmsController::class, 'uploadGalleryImages'])->middleware('permission:gallery.manage')->name('gallery.images');

            Route::get('/downloads', [CmsController::class, 'downloads'])->middleware('permission:downloads.manage')->name('downloads.index');
            Route::post('/downloads', [CmsController::class, 'storeDownload'])->middleware('permission:downloads.manage')->name('downloads.store');

            Route::get('/pages', [CmsController::class, 'pages'])->middleware('permission:pages.manage')->name('pages.index');
            Route::post('/pages', [CmsController::class, 'upsertPage'])->middleware('permission:pages.manage')->name('pages.upsert');

            Route::get('/contact-messages', [CmsController::class, 'contactMessages'])->middleware('permission:notices.manage|settings.manage')->name('contact.index');
            Route::patch('/contact-messages/{contactMessage}', [CmsController::class, 'updateContactStatus'])->middleware('permission:notices.manage|settings.manage')->name('contact.update');
        });

        // Homework & Assignment (no student file upload per RC-06)
        Route::get('/homework', [HomeworkController::class, 'index'])->middleware('permission:homework.view')->name('homework.index');
        Route::post('/homework', [HomeworkController::class, 'store'])->middleware('permission:homework.manage')->name('homework.store');
        Route::get('/homework/{homework}/completions', [HomeworkController::class, 'completions'])->middleware('permission:homework.manage')->name('homework.completions');
        Route::post('/homework/{homework}/completions', [HomeworkController::class, 'markCompletions'])->middleware('permission:homework.manage')->name('homework.completions.mark');

        // Library Management
        Route::get('/library/books', [LibraryController::class, 'books'])->middleware('permission:library.view')->name('library.books.index');
        Route::post('/library/books', [LibraryController::class, 'storeBook'])->middleware('permission:library.manage')->name('library.books.store');
        Route::get('/library/issues', [LibraryController::class, 'issues'])->middleware('permission:library.view')->name('library.issues.index');
        Route::post('/library/issues', [LibraryController::class, 'issueBook'])->middleware('permission:library.manage')->name('library.issues.store');
        Route::post('/library/issues/{bookIssue}/return', [LibraryController::class, 'returnBook'])->middleware('permission:library.manage')->name('library.issues.return');

        // Certificates & Official Documents
        Route::get('/certificates/templates', [CertificateController::class, 'templates'])->middleware('permission:certificates.view')->name('certificates.templates.index');
        Route::post('/certificates/templates', [CertificateController::class, 'storeTemplate'])->middleware('permission:certificates.issue')->name('certificates.templates.store');
        Route::get('/certificates/issued', [CertificateController::class, 'issued'])->middleware('permission:certificates.view')->name('certificates.issued.index');
        Route::post('/certificates/issue', [CertificateController::class, 'issue'])->middleware('permission:certificates.issue')->name('certificates.issue');
        Route::post('/certificates/{certificate}/cancel', [CertificateController::class, 'cancel'])->middleware('permission:certificates.cancel')->name('certificates.cancel');
        Route::get('/certificates/{certificate}/pdf', [CertificateController::class, 'pdf'])->middleware('permission:certificates.view')->name('certificates.pdf');

        // Paginated & Exportable General Reports Hub (SRS §19.2)
        Route::get('/reports/{family}', [GeneralReportsController::class, 'show'])
            ->where('family', '[a-z-]+')
            ->middleware('permission:reports.view')
            ->name('reports.family');
    });
});
