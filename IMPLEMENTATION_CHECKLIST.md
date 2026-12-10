# School Management System — Implementation Checklist

Strictly aligned with [school_management_system_srs.md](school_management_system_srs.md) (Section 24 Phase Order & Section 25 Definition of Done) and [docs/REQUIREMENT_CHANGES.md](docs/REQUIREMENT_CHANGES.md).

## Phase 0: Project Setup
- [x] Inspect repository and environment (`PHP 8.4`, `MySQL 8.0`, `Node 26`, `Composer 2.10`, Bangla TTF fonts)
- [x] Configure Laravel 13 + Laravel Sanctum REST API + Spatie Laravel Permission + mPDF (no Inertia.js per RC-01)
- [x] Configure Vite + Vue 3 (`<script setup lang="ts">`) + Vue Router + Pinia + Axios + Tailwind CSS v4
- [x] Configure `Asia/Dhaka` timezone, `bn`/`en` bilingual localization switcher, and local `Hind Siliguri` / `Noto Sans Bengali` fonts
- [x] Configure MySQL database settings in `.env`, `.env.example`, and `phpunit.xml`
- [x] Provision local MySQL databases (`sms`, `sms_test`) and verify `php artisan migrate`
- [x] Configure formatting & static checks (`pint.json`, `tsconfig.json`, `vue-tsc`, `npm run build`)
- [x] Establish base layouts (`PublicLayout`, `PortalLayout`, `AuthLayout`), reusable UI primitives, and centralized API/UI error handling
- [x] Maintain `README.md`, `docs/API.md`, `docs/REQUIREMENT_CHANGES.md`, and `IMPLEMENTATION_CHECKLIST.md`

## Phase 1: Identity and Configuration
- [x] Users schema (`phone` mandatory/unique, `email` nullable/unique, `username`/login_id, `is_active`, `must_change_password`, security audit timestamps)
- [x] Authentication APIs (login via phone/email/student_id, logout, current user, forced password change, admin-assisted/token password reset, throttling, disabled user blocking, auth security event logging)
- [x] Spatie roles (`Super Admin`, `School Admin`, `Teacher`, `Student`, `Parent / Guardian`, `Accountant`, `Office Staff`) and granular permissions (`dashboard.view`, `users.*`, `roles.*`, `classes.*`, `admissions.*`, `students.*`, `teachers.*`, `attendance.*`, `fees.*`, `invoices.*`, `payments.*`, `receipts.*`, `exams.*`, `marks.*`, `results.*`, `promotion.*`, `routines.*`, `notices.*`, `gallery.*`, `reports.*`, `settings.*`, `audit_logs.view`)
- [x] Dynamic Role & Permission management API + UI (cannot hardcode staff checks by role name alone)
- [x] User management API + UI (create, edit, activate/deactivate, reset temporary password)
- [x] Audit log service & viewer (`audit_logs` table + permission-protected query)
- [x] System Settings (school name bn/en, logo, seal, address/contact, website options, current session, Student ID format, Admission Roll format, Class Roll policy, currency/rounding/display, timezone, result publication settings, grading defaults, invoice/receipt prefix, PDF branding, portal options, admission form configuration)
- [x] Academic Sessions (create/edit, single `is_current` enforcement, controlled auditable transition/close without deleting history)
- [x] Dynamic Classes (create/edit/reorder/activate/deactivate, capacity, zero hardcoded class names)
- [x] Sections (belonging to class + optional session scoping, capacity, active status)
- [x] Subjects & Class-Session Subject configuration + Teacher assignments (class/section/subject, optional subject flag)
- [x] Seed baseline Play–Class 10 Bangladeshi school configuration & realistic sample data
- [x] Phase 1 Unit & Feature tests passing

## Phase 2: Admission and Student Records
- [x] Admin-configurable Admission Form fields (enable/disable/required settings)
- [x] Public online admission application submission with rate-limiting & secure file uploads
- [x] Admin admission workflow (Draft/Submitted/Under Review/Approved/Rejected/Withdrawn, filters, internal notes, rejection reason, duplicate approval prevention)
- [x] Concurrency-safe configurable Student ID & Admission Roll generator (`DB::transaction` + atomic sequence lock)
- [x] Atomic Admission Approval workflow (create/link student, Student ID, Admission Roll, initial enrollment, optional Class Roll, guardian relationship + auto-created Student & Guardian portal accounts with temporary credentials, optional admission fee invoice hook, audit record)
- [x] Student profiles (Bangla/English name, photo, DOB, gender, address, status transitions, restricted notes, attachments)
- [x] Guardian profiles & verified M:N student-guardian links (primary flag, relationship, verification status, strict data isolation)
- [x] Enrollment management (unique active class roll per session/class/section, enrollment history)
- [x] Student transfer / withdrawal workflow (preserve all history, non-destructive)
- [x] Phase 2 Unit & Feature tests passing (including concurrency & duplicate prevention)

## Phase 3: Fee and Accounting
- [x] Configurable manual payment methods (Cash default + admin-enabled manual methods; zero online gateway)
- [x] Dynamic Fee Types (name/code, category, frequency, default amount, mandatory/optional, refundable, discount eligibility, late fee config, active status)
- [x] Class/session Fee Structures & student/group/section/class assignments (prevent duplicates, preserve existing invoices)
- [x] Student Fee Concession Scheme (dynamic schemes, percentage/fixed/100% waiver, fee-type-specific rules, priority & conflict resolution, assignment history, `DECIMAL(12,2)` arithmetic, invoice snapshot)
- [x] Idempotent Invoice generation + concurrency-safe unique invoice numbers + immutable issued invoices + cancellation workflow with reason/actor/timestamp
- [x] Invoice PDF/print with Bangla typography & school branding
- [x] Transactional Cash Payment recording (partial/full invoice payment, duplicate submission guard, balance updates, receipt generation)
- [x] Receipt generation, unique receipt numbers, PDF/print, reprint, and permission-protected Reversal workflow (preserving ledger history)
- [x] All 11 Financial Reports (daily, date-range, monthly, class-wise, fee-type, student history, due/outstanding, overdue, discount/waiver, cashier-wise, cancelled/reversed)
- [x] Phase 3 Unit & Feature tests passing (all discount scenarios, partial payment, idempotency, reversal)

## Phase 4: Attendance and Routine
- [x] Student daily & bulk attendance entry (Present, Absent, Late, Leave + configurable statuses, date validation, unique per student/date/session)
- [x] Authorized student attendance edit/correction with reason & audit trail
- [x] Student attendance summaries, percentage, monthly/session reports, CSV/PDF export
- [x] Teacher/Staff daily attendance, monthly report, and authorized correction with audit history
- [x] Class Routine configuration (school days, periods/times, class/section routine, subject/teacher/room, teacher & section conflict validation, publish/unpublish, history, PDF/print)
- [x] Academic Calendar (school events, exam dates, holidays, audience visibility)
- [x] Phase 4 Feature & Unit tests passing

## Phase 5: Examination and Result
- [x] Dynamic Exam Types & Exam configurations (session, class, date range, subjects, publication settings)
- [x] Dynamic Mark Components per class/exam/subject (CQ, MCQ, Practical, Viva, Assignment, custom; max/pass marks, weight, order)
- [x] Configurable Grading & GPA scales + Result Calculation Configuration (component total rules, subject pass criteria, optional subject behavior, absent handling, rounding, ranking/tie method, failed subject policy)
- [x] Isolated deterministic Result Calculation Engine service
- [x] Marks Entry, validation, submission, verification, calculation, approval, publication, and controlled unpublish/correction with full actor audit trail
- [x] Deterministic Merit Ranking & tie handling
- [x] Result Outputs (individual marksheet, report card, class tabulation sheet, merit list, summary, Bangla PDF/print, archive)
- [x] Phase 5 Unit & Feature tests passing (Play–5 direct total, Class 6+ CQ/MCQ/Practical, tie ranking, workflow)

## Phase 6: Promotion
- [x] Dynamic Promotion Rules (source class, destination class or Graduated/Completed, session transition, min marks/GPA, subject pass requirements, failed limit, repeat/conditional/graduation behavior)
- [x] Eligibility preview (eligible vs non-eligible students, requires approved final result)
- [x] Transactional Promotion Execution (new session enrollment, new class roll, preserve Student ID & Admission Roll, preserve all historical data, rule version & actor audit, permission-protected manual exceptions)
- [x] Phase 6 Unit & Feature tests passing

## Phase 7: Portals and Public Website
- [x] Public Website pages (Home, About, History/Mission/Vision, Principal Message, Teacher Directory, Academic Info, Admission Info, Online Admission Form, Notice Board, Gallery & Albums, Class Routine, Public Result Search, Downloads, Achievements/Events, Contact page & form, Privacy Policy & Terms)
- [x] CMS management for static pages, notices, gallery, downloads, events, admission announcements
- [x] Public Result Search enforcing configured lookup keys and minimum privacy-safe fields (zero phone/address/DOB leak)
- [x] Teacher Portal (assigned classes/subjects, attendance, marks entry, routine, homework, notices)
- [x] Student Portal (own profile, attendance, fees/invoices/receipts, routine, homework, results & historical archive)
- [x] Parent / Guardian Portal (verified linked children switcher, strict child isolation, attendance, fees, routine, homework, results)
- [x] Admin Dashboard (live metrics, charts/summaries, recent activities)
- [x] Phase 7 Feature tests passing (parent data isolation, public result privacy, role-scoped portal checks)

## Phase 8: Additional Modules
- [x] Homework & Assignment (teacher assignment for assigned class/section/subject, student/parent view, teacher completion tracking & feedback)
- [x] Library Management (book catalog, issue/return to student/staff, available/issued tracking, optional fine config, history & reports)
- [x] Certificate & Document Management (configurable templates with merge fields, TC, Testimonial, Character, Completion certificate, Bangla PDF/print, certificate numbering, issue/cancel history)
- [x] Comprehensive paginated Reports suite (all 11 report families in SRS §19.2 with filter, export CSV/PDF, print)
- [x] Phase 8 Feature tests passing

## Phase 9: Hardening and Deployment
- [x] Security audit (CSRF, XSS, SQLi, upload validation, rate limiting, policy/gate coverage on every endpoint, audit log completeness)
- [x] Performance audit (N+1 query checks, pagination checks, DB indexes review, dashboard query optimization)
- [x] Full Unit & Feature test suite passing with zero skipped/relaxed assertions against MySQL
- [x] CLI database backup & restore scripts (`scripts/backup.sh`, `scripts/restore.sh`) + verified backup/restore test
- [x] Production deployment guide, staff training guide (English & Bangla quick guide), and final documentation review
