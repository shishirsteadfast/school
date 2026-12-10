# SOFTWARE REQUIREMENTS SPECIFICATION (SRS)

## School Website & School Management System (SMS / School ERP)

**Document Version:** 1.0\
**Status:** Development Baseline\
**Project Type:** Public School Website + School Management ERP +
Student/Parent/Teacher Portals\
**Target Institution:** Bangladesh rural school, Bangla medium, Play to
Class 10\
**Recommended Stack:** Laravel (latest stable compatible release), Vue
3, Inertia.js (preferred for initial implementation), MySQL, Tailwind
CSS\
**Primary Currency:** BDT (৳)\
**Timezone:** Asia/Dhaka\
**Locale:** Bengali (bn-BD) with English technical/admin support where
needed

------------------------------------------------------------------------

# 1. Purpose and Instructions for AI Development Agents

This SRS is the authoritative requirements source for the project.
Implement the system according to this document. Do not silently remove,
simplify, reinterpret, or hardcode requirements.

## 1.1 Agent Rules

1.  Read this SRS fully before implementation.
2.  Build in the phase order defined in Section 24.
3.  Before coding a module, inspect existing architecture, migrations,
    routes, models, policies, and tests.
4.  Do not duplicate existing functionality or create conflicting
    schema.
5.  Do not hardcode class names, fee types, exam types, grading scales,
    promotion rules, user roles, academic sessions, or school-specific
    values.
6.  All configurable school rules must be stored in the database and
    managed through authorized admin interfaces.
7.  Use migrations, seeders, factories, validation, authorization,
    service classes, and automated tests.
8.  Never use destructive database operations in production. Preserve
    historical records.
9.  Do not delete financial, academic, admission, attendance, or
    published-result history. Use status, archive, reversal, or
    correction workflows.
10. If a requirement is ambiguous, record the ambiguity and ask the
    project owner; do not invent a consequential business rule.
11. Do not mark a feature complete until its acceptance criteria and
    tests pass.
12. Maintain `README.md`, setup instructions, environment example, API
    documentation, and an implementation checklist.
13. Keep the UI responsive, accessible, simple, and usable by
    non-technical school staff.
14. Use Bangla-friendly fonts and ensure Bangla text renders correctly
    in web pages and generated PDFs.
15. All dates, academic periods, and displayed times must respect the
    Asia/Dhaka timezone unless explicitly configured otherwise.

## 1.2 Terminology

-   **School Admin:** Authorized school-level administrator.
-   **Super Admin:** Highest-privilege system user.
-   **Academic Session:** A school year/session.
-   **Class:** Configurable academic level, e.g. Play, Nursery, KG,
    Class 1--10.
-   **Section:** A subdivision of a class, e.g. A, B.
-   **Enrollment:** A student's placement in a class/section during a
    specific academic session.
-   **Student ID:** Permanent school-wide identifier.
-   **Admission Roll:** Roll assigned at admission; may be retained as
    historical admission identifier.
-   **Class Roll:** Session/class/section-specific roll; may change
    after promotion or session transition.
-   **Fee Type:** Configurable charge type, e.g. monthly tuition,
    picnic, class test.
-   **Fee Scheme:** Student concession/benefit configuration, e.g. Staff
    Student, Full Fee Waiver.
-   **Invoice:** A bill containing one or more fee items.
-   **Receipt:** Evidence of a recorded cash/manual payment.
-   **Exam Component:** A mark component such as CQ, MCQ, Practical,
    Written, Viva.
-   **Published Result:** A result visible to eligible
    students/guardians/public search according to privacy settings.

------------------------------------------------------------------------

# 2. Project Scope

The system consists of:

1.  Public school website.
2.  Super Admin / School Admin management panel.
3.  Teacher portal.
4.  Student portal.
5.  Parent/Guardian portal.
6.  Accountant and Office Staff access based on configurable roles and
    permissions.
7.  Admission, academic, examination, result, promotion, attendance,
    fees, and school operations modules.

## 2.1 Out of Scope for Initial Release

-   Online payment gateway (bKash, Nagad, Rocket, card, etc.).
-   Automated bank/payment reconciliation.
-   Native Android/iOS applications.
-   Multi-school SaaS tenancy unless separately approved.
-   Biometric attendance hardware integration.
-   Automated SMS/WhatsApp delivery unless a provider and budget are
    approved.

The architecture should not prevent future integration, but these
features must not be represented as implemented in the initial release.

------------------------------------------------------------------------

# 3. Business Objectives

-   Digitize admission and student records.
-   Maintain accurate session-based academic history.
-   Manage manual/cash fee collection with invoice and receipt.
-   Support flexible fee types and student-specific concessions.
-   Configure class-specific exam and result rules.
-   Publish results securely.
-   Promote students between classes without losing history.
-   Allow parents to monitor linked children.
-   Provide public school information and admission access.
-   Reduce manual errors through validation, audit logs, and reports.

------------------------------------------------------------------------

# 4. User Roles, Authentication and Authorization

Use Laravel authentication and **Spatie Laravel Permission** for roles
and permissions. Authorization must be enforced server-side using
middleware, policies, gates, and service-level checks. Hiding a UI
button is not authorization.

## 4.1 Required Roles

-   Super Admin
-   School Admin (if distinct from Super Admin)
-   Teacher
-   Student
-   Parent / Guardian
-   Accountant
-   Office Staff

Accountant and Office Staff must be managed through configurable Spatie
roles/permissions. Their access must not be hardcoded only by role name.

## 4.2 Permission Examples

-   `dashboard.view`
-   `users.view`, `users.create`, `users.update`, `users.deactivate`
-   `roles.view`, `roles.manage`
-   `classes.view`, `classes.manage`
-   `admissions.view`, `admissions.review`, `admissions.approve`,
    `admissions.reject`
-   `students.view`, `students.create`, `students.update`,
    `students.transfer`
-   `teachers.view`, `teachers.manage`
-   `attendance.view`, `attendance.manage`, `attendance.correct`
-   `fees.view`, `fees.configure`, `fees.assign`
-   `invoices.create`, `invoices.view`, `invoices.cancel`
-   `payments.collect`, `payments.view`, `payments.reverse`
-   `receipts.print`
-   `exams.manage`, `marks.enter`, `marks.verify`
-   `results.calculate`, `results.approve`, `results.publish`,
    `results.unpublish`
-   `promotion.configure`, `promotion.execute`
-   `routines.manage`
-   `notices.manage`
-   `gallery.manage`
-   `reports.view`, `reports.export`
-   `settings.manage`
-   `audit_logs.view`

Super Admin may have all permissions. Other roles must be assigned
least-privilege permissions.

## 4.3 Portal Data Access

-   Student can view only their own profile, attendance, fees, routine,
    assignments, and results.
-   Parent/Guardian can view only children explicitly linked and
    verified to that account.
-   Teacher can access only assigned classes/sections/subjects unless
    separately granted.
-   Accountant can access financial data only according to assigned
    permissions.
-   Office Staff can access admission/student/admin tasks according to
    permissions.
-   Public users must not access private student data, unpublished
    results, invoices, or internal documents.

## 4.4 Authentication Requirements

-   Secure login/logout.
-   Password hashing using Laravel defaults.
-   Password reset flow.
-   Account active/inactive status.
-   Session security.
-   Login throttling.
-   Optional configurable password policy.
-   Optional two-factor authentication as future enhancement.
-   Prevent disabled users from authenticating.
-   Log important authentication/security events.

------------------------------------------------------------------------

# 5. Public Website Requirements

## 5.1 Pages

-   Home
-   About School
-   History / Mission / Vision
-   Head Teacher / Principal Message
-   Teacher Directory
-   Academic Information
-   Admission Information
-   Online Admission Form
-   Notice Board
-   Gallery and albums
-   Class Routine
-   Public Result Search
-   Downloads
-   Achievements / Events
-   Contact page and contact form
-   Privacy policy and terms (where required)

## 5.2 Content Management

Authorized users can create, edit, publish, unpublish, schedule, and
archive: - Notices - Gallery albums and images - Downloadable
documents - Events - Static pages - Admission announcements

Every public content item should support title, slug (where applicable),
content, publish status, publish date, author, and optional
attachment/image.

## 5.3 Public Result Privacy

Public result search must expose only the minimum approved information.
The school must configure whether search uses Student ID, Exam Roll,
Admission Roll, or a combination. Do not expose guardian phone, address,
date of birth, or sensitive student data.

------------------------------------------------------------------------

# 6. Dynamic Academic Configuration

## 6.1 Dynamic Class Management

Classes must be database-driven. Do not hardcode Play, Nursery, KG, or
Class 1--10 in application logic.

Class fields: - name - code (unique) - sequence/order - optional
level/category - description - active status - created/updated
timestamps

Functions: - Create/edit/view class - Reorder classes -
Activate/deactivate - Configure sections - Configure subjects -
Configure exam/result rules - Configure promotion rules - Configure fee
structure - Set student capacity (optional)

Class deactivation must not delete historical enrollments or academic
records.

## 6.2 Section Management

Sections belong to a class and may be session-specific if the school
requires it. Fields include name, code, capacity (optional), active
status, and class relationship.

## 6.3 Academic Session

-   Create and configure session name, start date, end date, active
    status.
-   Only one session may be marked current at a time, unless explicitly
    supporting separate academic calendars.
-   Preserve historical session data.
-   Session transition must be controlled and auditable.
-   Session closing must not automatically delete or overwrite records.

## 6.4 Subject Management

-   Create/edit/deactivate subjects.
-   Subject code and name.
-   Assign subjects to classes and sessions.
-   Optional subject category/type.
-   Assign teacher(s) to class/section/subject.
-   Support optional subjects and subject-specific result rules.

## 6.5 Enrollment

A student may have multiple enrollment records across sessions.
Enrollment stores: - student - academic session - class - section -
class roll - enrollment status - enrollment date - promotion/transfer
source where relevant

Enforce uniqueness for active class roll within the applicable
session/class/section.

------------------------------------------------------------------------

# 7. Admission Management

## 7.1 Online Application

Public applicant can submit an admission application using an
admin-configurable form.

Minimum data: - applicant/student name - date of birth (if required) -
gender (if required by school) - requested class - applicant/guardian
name - relationship - guardian phone - address - previous school
(optional) - required documents - applicant photo
(optional/configurable) - declaration/consent

The form must be configurable to enable/disable fields and mark fields
required.

## 7.2 Application Workflow

Statuses: - Draft (optional) - Submitted / Pending - Under Review
(optional) - Approved - Rejected - Withdrawn (optional)

Admin can: - View/filter/search applications. - Review submitted details
and documents. - Approve or reject. - Add internal notes. - Add
rejection reason. - Record admission fee status if applicable. - Prevent
duplicate approval.

## 7.3 Approval Actions

On approval, in a database transaction: 1. Create or link student
profile. 2. Generate permanent Student ID using configurable format. 3.
Generate Admission Roll using configurable format. 4. Create initial
enrollment for selected academic session/class/section. 5. Generate
class roll if configured at admission. 6. Assign guardian relationship
and portal account invitation/credentials according to approved account
policy. 7. Create applicable admission fee invoice if configured. 8.
Record approval actor and timestamp. 9. Mark application approved.

If any critical step fails, transaction must roll back; application must
not become partially approved.

## 7.4 Identifier Rules

-   Student ID must be unique and permanent.
-   Admission Roll must be unique according to configured scope.
-   Class Roll is session/class/section-specific and may change.
-   Identifier generation must be concurrency-safe.
-   Format must be configurable; do not rely on uncontrolled random
    strings.
-   Historical identifiers must remain searchable.

------------------------------------------------------------------------

# 8. Student and Guardian Management

## 8.1 Student Profile

-   Student ID
-   Admission Roll
-   name (Bangla and optional English)
-   photo
-   date of birth
-   gender (configurable)
-   contact/address fields
-   guardian relationship
-   admission date
-   current status
-   notes (restricted)
-   document attachments

## 8.2 Student Status

Suggested statuses: - Applicant - Active - Inactive - Transferred -
Graduated - Withdrawn

Status transitions must be controlled and audited.

## 8.3 Guardian Relationship

-   A student may have one or more guardians.
-   A guardian may be linked to multiple students.
-   Store relationship, primary guardian flag, contact details, and
    verification status.
-   Parent portal access requires explicit verified linking.
-   Do not expose one child's data to another unrelated guardian.

## 8.4 Student Transfer / Withdrawal

-   Record transfer date, reason, destination school (optional), and
    authorized user.
-   Generate transfer certificate if configured.
-   Preserve fees, attendance, results, and enrollment history.
-   Do not delete student records.

------------------------------------------------------------------------

# 9. Student Fee Concession Scheme (Student Benefit System)

The recommended module name is **Student Fee Concession Scheme**. UI may
display "Student Fee Scheme" or Bangla equivalent "শিক্ষার্থী ফি
ছাড়/সুবিধা".

## 9.1 Dynamic Scheme Management

Admin can create, edit, activate/deactivate schemes. Do not hardcode
scheme names or percentages.

Example schemes: - Regular Student - Staff Student - Partial Fee
Concession - Full Fee Waiver - Scholarship (future/optional)

Scheme fields: - name - unique code - description - benefit type -
active status - effective date range - optional applicable
sessions/classes - approval requirement - priority - maximum discount
cap (optional)

## 9.2 Benefit Types

-   Percentage discount
-   Fixed amount discount
-   100% waiver/exemption
-   Fee-type-specific benefit

Each scheme rule must specify: - applicable fee types - discount type -
discount value - optional maximum amount - eligibility conditions -
effective period - whether the fee is exempt or discounted

## 9.3 Example Business Rules

-   Staff Student: 25% discount, configurable to apply to all or
    selected fee types.
-   Full Fee Waiver: 100% waiver for all selected eligible fee types.
-   Partial Fee Concession: monthly tuition may be 100% waived while
    picnic, class test, and other fees remain payable.
-   Scheme names and rules must be configurable by Admin.

## 9.4 Assignment and History

-   Assign scheme to a student.
-   Set start/end dates.
-   Record reason, approval, assigned by, and status.
-   Preserve assignment history.
-   A student may have multiple schemes only if rules permit.
-   Prevent overlapping benefits from producing unintended duplicate
    discounts.
-   Define scheme priority and conflict resolution.
-   Invoice must store a snapshot of applied scheme and discount
    calculation.
-   Changing a scheme later must not alter already issued invoices.

## 9.5 Discount Calculation

For each invoice item: 1. Determine base amount. 2. Determine applicable
active schemes. 3. Apply eligible rules in configured priority. 4. Apply
caps and rounding policy. 5. Ensure discount does not exceed item
amount. 6. Store base amount, discount, and payable amount. 7. Store
calculation metadata/snapshot for audit.

Default rounding: BDT to 2 decimal places internally; display may show 2
decimals or whole taka based on school setting. Do not use
floating-point arithmetic for money; use DECIMAL database columns and
appropriate decimal calculations.

------------------------------------------------------------------------

# 10. Fee and Cash Accounting Management

## 10.1 No Online Payment

Initial release supports manual/cash collection only. Do not add a
payment gateway or claim online payment is supported.

Payment methods may include configurable manual methods: - Cash
(default) - Other manually recorded method (only if enabled by Admin)

## 10.2 Dynamic Fee Types

Admin can create any fee type: - Monthly Tuition Fee - Admission Fee -
Registration Fee - Examination Fee - Class Test Fee - Picnic Fee -
Sports Fee - Annual Fee - Session Fee - Certificate Fee - Late Fee -
Other Fee

Fee type fields: - name/code - category - collection frequency:
one-time, monthly, quarterly, yearly, exam/event-based, custom - default
amount (optional) - mandatory/optional - refundable flag - discount
eligibility - late fee configuration (optional) - active status

Do not hardcode a fixed list of fee types.

## 10.3 Fee Structure and Assignment

-   Configure class/session fee structures.
-   Assign fee to class, section, individual student, or eligible group.
-   Support student-specific amount/override with reason and permission.
-   Support due date.
-   Support optional fee collection.
-   Prevent duplicate fee assignment for same student/period/item.
-   Fee structure changes must not silently modify existing invoices.

## 10.4 Invoice

Invoice fields: - invoice number (unique) - student - academic session -
issue date - due date - line items - subtotal - discounts/waivers -
total payable - amount paid - balance due - status - created by

Statuses: - Draft - Issued - Partially Paid - Paid - Overdue - Cancelled

Rules: - Invoice generation must be idempotent for the same
student/fee/period. - Invoice number generation must be
concurrency-safe. - Issued invoice is immutable in financial meaning;
corrections use adjustment/cancellation workflows. - Cancelled invoice
must retain reason, actor, and timestamp. - Invoice PDF/print must show
school identity, invoice number, student identity, itemized fees,
discounts, payable, paid, due, date, and payment instructions (cash
office).

## 10.5 Cash Payment

-   Record payment against one or more invoices if allowed.
-   Support partial payment.
-   Support advance payment only if a defined student credit/advance
    ledger is implemented.
-   Record amount, date/time, method, received by, reference/remarks.
-   Validate payment amount and outstanding balance.
-   Prevent accidental duplicate submission.
-   Payment recording must update invoice balance transactionally.
-   Issue receipt after successful payment.

## 10.6 Receipt

-   Unique receipt number.
-   Student and payer details.
-   Payment amount.
-   Invoice allocation.
-   Payment date.
-   Received by.
-   Print/download PDF.
-   Reprint existing receipt.
-   Reversal/cancellation requires permission and reason.
-   Reversed payment must not be erased; ledger must show reversal.

## 10.7 Financial Reports

-   Daily collection
-   Date-range collection
-   Monthly collection
-   Class-wise collection
-   Fee-type collection
-   Student payment history
-   Outstanding/due report
-   Overdue report
-   Discount/waiver report
-   Cashier-wise collection
-   Cancelled/reversed transaction report

------------------------------------------------------------------------

# 11. Attendance Management

## 11.1 Student Attendance

Statuses: - Present - Absent - Late - Leave - Optional configurable
statuses

Features: - Daily class/section attendance. - Bulk attendance entry. -
Attendance date validation. - Prevent duplicate attendance for same
student/date/session. - Edit/correction with permission and reason. -
Attendance summary by student/class/month/session. - Attendance
percentage. - Parent/student portal visibility. - Export/print reports.

## 11.2 Teacher/Staff Attendance

-   Daily attendance.
-   Status and remarks.
-   Monthly report.
-   Authorized correction with audit history.

------------------------------------------------------------------------

# 12. Examination and Dynamic Result Engine

## 12.1 Exam Management

Admin can create: - Exam name/type - Academic session - class - exam
date range - applicable subjects - marks configuration - result status -
publication settings

Exam types must be dynamic, e.g. Half Yearly, Annual, Class Test, Model
Test.

## 12.2 Dynamic Mark Components

For each class/exam/subject, configure components: - Written - CQ -
MCQ - Practical - Viva - Assignment - Other custom component

Each component: - name - maximum marks - minimum/pass marks (optional) -
weight (if weighted calculation is used) - order - enabled status

Examples: - Play--Class 5: total subject marks entered directly or
through configurable components. - Class 6--10: CQ, MCQ, Practical or
any configured components. These examples are not hardcoded limits;
Admin may configure any class's scheme.

## 12.3 Result Calculation Configuration

Configure: - component total rules - subject total - pass criteria -
grading scale - GPA scale - optional subject behavior - absent
handling - rounding - merit/ranking method - failed subject policy

The calculation engine must be deterministic, testable, and isolated in
service/domain logic---not duplicated in controllers or Vue components.

## 12.4 Grade and GPA

-   Admin-configurable grading scale.
-   Grade boundaries and grade points.
-   Class/session/exam-specific configuration if required.
-   Support pass/fail and optional subject rules.
-   Do not assume one national grading rule is always applicable; make
    the rule configurable.
-   Display exact configured calculation details in result reports.

## 12.5 Marks Entry and Approval

Workflow: 1. Teacher enters marks for assigned subject/class. 2. System
validates component limits and required fields. 3. Teacher submits
marks. 4. Authorized reviewer verifies. 5. Result calculation runs. 6.
Admin approves. 7. Admin publishes. 8. Published result becomes visible
according to access rules.

Rules: - Marks cannot exceed component maximum. - Missing/absent marks
must be represented explicitly, not silently converted to zero unless
configured. - Published results require controlled
correction/unpublish. - Record who entered, verified, approved,
published, and modified marks.

## 12.6 Merit Position / Ranking

Support configurable: - class ranking - section ranking - total marks or
GPA ranking - tie handling - absent/fail eligibility - rank display
policy

Use deterministic tie rules configured by the school. Avoid assigning
arbitrary unique ranks if equal scores should share rank.

## 12.7 Result Outputs

-   Individual marksheet
-   Report card
-   Class tabulation sheet
-   Merit list
-   Result summary
-   PDF and print
-   Public result lookup
-   Student/Parent portal result
-   Previous session result archive

------------------------------------------------------------------------

# 13. Promotion and Academic Progression

## 13.1 Dynamic Promotion Rules

Admin configures: - source class - destination class - academic session
transition - minimum overall marks/GPA - minimum subject pass
requirements - failed subject limit - optional conditional promotion -
repeat/not-promoted behavior - graduation/completion behavior - approval
requirement

## 13.2 Promotion Execution

-   Preview eligible/non-eligible students.
-   Validate final result is approved.
-   Execute promotion in a transaction.
-   Create new enrollment for next session/class.
-   Generate new class roll.
-   Preserve Student ID and Admission Roll.
-   Preserve previous enrollment, result, attendance, and fees.
-   Record promotion history, rule version, actor, timestamp.
-   Support manual exception only with permission and reason.

## 13.3 Class 10 Completion

Destination may be configurable as Graduated/Completed rather than a
next class. Do not assume Class 10 is always the last class in future
configurations.

------------------------------------------------------------------------

# 14. Class Routine Management

-   Configure school days.
-   Configure periods and start/end times.
-   Create class/section routine.
-   Assign subject and teacher.
-   Assign room (optional).
-   Validate teacher conflicts.
-   Validate section/class period conflicts.
-   View teacher-wise routine.
-   View student/class routine.
-   Publish/unpublish routine.
-   Download/print PDF.
-   Maintain routine history where useful.

------------------------------------------------------------------------

# 15. Homework and Assignment

-   Teacher creates assignment for assigned class/section/subject.
-   Title, description, attachment, assigned date, due date.
-   Student/Parent can view assignment.
-   Submission support may be configurable (initial release may support
    status/attachment if approved).
-   Teacher can review and provide feedback.
-   Track completion status.

------------------------------------------------------------------------

# 16. Library Management

-   Book catalog: title, author, ISBN/code, category, quantity, shelf
    (optional).
-   Issue book to student/staff.
-   Due date and return date.
-   Track available/issued copies.
-   Fine configuration (optional).
-   Issue/return history.
-   Reports.

------------------------------------------------------------------------

# 17. Certificate and Document Management

-   Configurable certificate templates.
-   Student information merge fields.
-   Transfer certificate.
-   Testimonial.
-   Character certificate.
-   Completion certificate.
-   Generate PDF and print.
-   Certificate number and issue history.
-   Authorized issue/cancel workflow.
-   Preserve generated document record.

------------------------------------------------------------------------

# 18. Notice, Gallery, Events and Downloads

## 18.1 Notices

-   Create/edit/publish/archive.
-   Categories.
-   Target audience: public, class, section, teachers, students,
    parents.
-   Publish date and optional expiry.
-   Attachment support.
-   Public notice board and portal notice feed.

## 18.2 Gallery

-   Albums and images.
-   Caption, event/date, display order.
-   Image validation and safe storage.
-   Publish/unpublish.
-   Responsive gallery.

## 18.3 Events and Calendar

-   School events.
-   Exam dates.
-   Holidays.
-   Academic calendar.
-   Audience visibility.

## 18.4 Downloads

-   Syllabus, forms, routines, academic documents.
-   Title, category, file, publication status.

------------------------------------------------------------------------

# 19. Dashboard and Reports

## 19.1 Admin Dashboard

-   Total active students.
-   Students by class/section.
-   Teachers/staff count.
-   Pending admissions.
-   Today's attendance.
-   Fee collection summary.
-   Total due.
-   Upcoming exams/events.
-   Recent notices.
-   Recent system activities (permission-based).

## 19.2 Reports

All reports should support appropriate filters, pagination, export, and
print: - Student list - Admission applications - Class/section roster -
Attendance - Fees and collection - Due/overdue - Result/merit -
Promotion - Teacher assignment - Library - Audit activity

Do not load entire large datasets into memory unnecessarily. Use
database pagination and optimized queries.

------------------------------------------------------------------------

# 20. System Settings

-   School name (Bangla/English)
-   Logo and seal
-   Address/contact
-   Website settings
-   Current academic session
-   Student ID format
-   Admission Roll format
-   Class Roll policy
-   Currency and money display
-   Timezone
-   Result publication settings
-   Grading defaults
-   Invoice/receipt prefix
-   PDF branding
-   Public/private portal options
-   Admission form configuration
-   Notification preferences

Settings must be validated and permission-protected.

------------------------------------------------------------------------

# 21. Non-Functional Requirements

## 21.1 Security

-   Follow Laravel security best practices.
-   Validate all input server-side.
-   Use CSRF protection for web forms.
-   Prevent SQL injection through ORM/query parameterization.
-   Escape output to prevent XSS.
-   Secure file uploads: allowed types, size limits, generated
    filenames, storage outside executable public paths where possible.
-   Enforce authorization on every protected endpoint.
-   Rate-limit login, public forms, and sensitive endpoints.
-   Do not expose secrets in code or logs.
-   Use environment variables for credentials.
-   Audit critical financial, admission, result, permission, and
    settings actions.

## 21.2 Performance

-   Paginate listing pages.
-   Use eager loading appropriately.
-   Avoid N+1 queries.
-   Add indexes to frequently filtered/unique columns.
-   Use queues for heavy PDF/bulk operations if necessary.
-   Optimize dashboard queries.
-   Define practical performance targets after expected user/data volume
    is confirmed.

## 21.3 Reliability and Data Integrity

-   Use transactions for admission approval, payment collection,
    promotion, and result publication.
-   Enforce database constraints for critical uniqueness.
-   Provide backup and restore procedures.
-   Preserve historical records.
-   Prevent duplicate submissions/idempotency issues.

## 21.4 Usability

-   Responsive desktop/tablet/mobile.
-   Simple Bangla-friendly interface.
-   Consistent forms and validation messages.
-   Loading states and disabled submit buttons during requests.
-   Empty states, error states, and confirmation dialogs.
-   Search, filter, sorting, pagination on data tables.
-   Accessible labels and keyboard-friendly controls.

## 21.5 Localization

-   Support Bangla names and content.
-   UTF-8 throughout.
-   Bangla-capable PDF fonts.
-   Configurable Bangla/English date and number presentation where
    feasible.
-   Store canonical dates in database; format for display.

------------------------------------------------------------------------

# 22. Technical Architecture and Code Standards

## 22.1 Preferred Structure

Use a maintainable modular Laravel application: - Domain/module-oriented
folders where practical. - Controllers remain thin. - Form Requests for
validation. - Policies for authorization. - Services/actions for
business workflows. - Dedicated calculation services for fees, results,
and promotion. - Eloquent models with clear relationships. -
API/resource classes if REST endpoints are used. - Events/jobs for
non-critical asynchronous tasks. - Tests for service/domain rules.

Avoid unnecessary abstraction, but do not put complex business logic
directly in controllers or UI components.

## 22.2 Frontend

-   Vue 3.
-   Reusable layout, form, table, modal, status badge, and filter
    components.
-   Centralized validation/error display.
-   Consistent route/navigation permissions.
-   Responsive public website and portals.
-   Do not rely on frontend-only calculations for authoritative
    fees/results.

## 22.3 Database

-   MySQL with foreign keys.
-   Use appropriate indexes.
-   Money stored as DECIMAL, not floating point.
-   Use soft deletes only where appropriate; financial/history tables
    require explicit status/reversal strategy.
-   Use timestamps and actor references for audit-sensitive operations.
-   Avoid storing derived values without a reason; where snapshots are
    required (invoice/result publication), store versioned calculation
    evidence.

## 22.4 API / Route Standards

-   Named routes.
-   Consistent response/error patterns.
-   Validation errors are understandable.
-   Authentication and permission middleware.
-   No sensitive fields in responses.
-   Document key endpoints.
-   Protect public endpoints from abuse.

------------------------------------------------------------------------

# 23. Required Testing

## 23.1 Unit Tests

-   Student identifier generation.
-   Fee discount/waiver calculations.
-   Invoice totals and balance.
-   Payment allocation and reversal.
-   Result component totals.
-   Grade/GPA calculation.
-   Ranking/tie rules.
-   Promotion eligibility.
-   Class roll generation.

## 23.2 Feature Tests

-   Admission submit/approve/reject.
-   Student/guardian linking.
-   Role and permission enforcement.
-   Fee invoice generation.
-   Cash payment and receipt.
-   Partial payment.
-   Attendance entry.
-   Marks entry/verification/approval/publication.
-   Promotion execution.
-   Parent portal data isolation.
-   Public result privacy.

## 23.3 Acceptance Test Principles

-   Test normal, boundary, invalid, duplicate, unauthorized, and
    concurrent cases.
-   Verify historical data remains unchanged after configuration
    updates.
-   Verify inactive classes/fee types/schemes cannot be newly assigned
    but remain visible in history.
-   Verify all critical workflows use transactions.

------------------------------------------------------------------------

# 24. Development Phases and Dependency Order

AI agents must implement in this order and keep a checklist.

## Phase 0: Project Setup

-   Inspect repository and environment.
-   Set up Laravel/Vue/Inertia or approved architecture.
-   Configure database, formatting, tests, linting.
-   Create README and `.env.example`.
-   Establish base layout and error handling.

## Phase 1: Identity and Configuration

-   Authentication.
-   Users.
-   Spatie roles/permissions.
-   School settings.
-   Academic sessions.
-   Dynamic classes, sections, subjects.

## Phase 2: Admission and Student Records

-   Admission form/configuration.
-   Application workflow.
-   Approval/rejection.
-   Identifier generation.
-   Student profiles.
-   Guardian links.
-   Enrollment and transfer.

## Phase 3: Fee and Accounting

-   Fee types.
-   Fee structures.
-   Student Fee Concession Scheme.
-   Assignments.
-   Invoice generation.
-   Cash payment.
-   Receipt.
-   Due and financial reports.

## Phase 4: Attendance and Routine

-   Student attendance.
-   Staff attendance.
-   Routine and conflict validation.
-   Academic calendar.

## Phase 5: Examination and Result

-   Exam configuration.
-   Mark components.
-   Marks entry.
-   Grading/GPA.
-   Ranking.
-   Approval/publication.
-   Marksheet and reports.

## Phase 6: Promotion

-   Promotion rule configuration.
-   Eligibility preview.
-   Promotion execution.
-   New enrollment/roll.
-   History.

## Phase 7: Portals and Public Website

-   Teacher portal.
-   Student portal.
-   Parent portal.
-   Public pages.
-   Notice/gallery/downloads.
-   Public result lookup.

## Phase 8: Additional Modules

-   Homework.
-   Library.
-   Certificates.
-   Events.
-   Advanced reports.

## Phase 9: Hardening and Deployment

-   Security review.
-   Performance review.
-   Full regression tests.
-   Backup/restore test.
-   Production deployment.
-   User documentation and staff training.

------------------------------------------------------------------------

# 25. Definition of Done (Per Feature)

A feature is complete only when: 1. Database migration is present and
reversible where appropriate. 2. Model relationships and constraints are
correct. 3. Backend validation is implemented. 4. Authorization is
enforced server-side. 5. Business logic is in an appropriate
service/action. 6. UI supports create/view/update/status actions
required by scope. 7. Search/filter/pagination are provided for relevant
listings. 8. Loading, empty, success, and error states are handled. 9.
Audit/history requirements are met. 10. Unit/feature tests pass. 11. No
unrelated module is broken. 12. Documentation/checklist is updated. 13.
Feature is tested with realistic Bangladeshi school data and Bangla
text.

------------------------------------------------------------------------

# 26. Critical Acceptance Scenarios

## Scenario A: Dynamic Class

Admin creates "Nursery 2", orders it between Nursery and KG, assigns
sections and subjects. The new class is usable without code changes.
Deactivating it does not remove historical data.

## Scenario B: Admission

Applicant submits form. Admin rejects with reason; no student record is
created. Another application is approved; unique Student ID and
Admission Roll are generated, enrollment is created, and approval is
auditable.

## Scenario C: Staff Student Discount

Admin creates Staff Student scheme with 25% discount for selected fee
types and assigns it to a student. Invoice calculates discount correctly
and stores a snapshot.

## Scenario D: Partial Fee Concession

Student has monthly tuition fully waived but picnic and class-test fees
payable. Invoice shows each fee separately, correct waiver, and
remaining payable amount.

## Scenario E: Full Fee Waiver

Admin configures 100% waiver for selected eligible fees. Invoice total
payable becomes zero for those items, while excluded fees remain
payable.

## Scenario F: Dynamic Fee

Admin creates "Annual Picnic Fee", assigns it to selected
classes/students, generates invoice, collects cash, and prints receipt.
No code change is required.

## Scenario G: Result Rules

Play--Class 5 uses direct total marks. Class 6 uses CQ/MCQ/Practical.
Admin changes component maximums and grading rules; calculation follows
configured rules and validates totals.

## Scenario H: Promotion

After final result approval, Admin previews eligible students and
promotes them. Student ID remains unchanged, new enrollment and class
roll are created, and previous results remain accessible.

## Scenario I: Parent Privacy

Parent A can view only linked child records. Parent A cannot access
another student's fees/results by changing URL or request parameters.

## Scenario J: Cash Payment Integrity

A partial cash payment updates invoice balance and creates receipt.
Duplicate request does not create duplicate payment. Reversal requires
permission and reason and preserves ledger history.

------------------------------------------------------------------------

# 27. Final Project Constraints

-   The system is for a single school in the initial release.
-   School is Bangla medium, Play to Class 10 at initial setup.
-   Class names and count are dynamic, not fixed.
-   No online payment gateway in initial release.
-   Cash/manual payment, invoice, receipt, and due tracking are
    mandatory.
-   Fee types are dynamic and not limited to monthly tuition.
-   Student Fee Concession Scheme is dynamic.
-   Result rules are class/exam/subject configurable.
-   Promotion rules are configurable.
-   Public website and all portals are part of the project.
-   No feature may compromise financial or academic historical records.
-   All critical operations must be auditable.

**This SRS is the baseline for implementation. Any change to scope or
business rules must be recorded as a requirement change before
implementation.**
