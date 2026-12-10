# REST API Documentation (`/api/v1`)

All REST API endpoints return JSON with a consistent response envelope:

### Success Response
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```
Paginated resource collections preserve `data`, `links`, and `meta`.

### Error Response
```json
{
  "success": false,
  "message": "Validation failed",
  "code": "VALIDATION_ERROR",
  "errors": {
    "phone": ["The phone field is required."]
  }
}
```

### Authentication
- **SPA Cookie Auth (Sanctum Stateful):** Call `GET /sanctum/csrf-cookie`, then `POST /api/v1/auth/login` with `{ "identifier": "017...", "password": "..." }`.
- **Bearer Token Auth:** `POST /api/v1/auth/token` or pass `Authorization: Bearer <token>`.
- **Login Identifier:** Phone number (mandatory on all accounts), Email (optional), or Student/User ID (`login_id`).

---

## Phase 0 Endpoints
| Method | Endpoint | Auth | Description |
|---|---|---|---|
| `GET` | `/api/v1/health` | Public | Application, timezone, locale, and runtime status check |

*(Additional phase endpoints are documented here as each phase is implemented.)*

## Phase 1 Endpoints
| Method | Endpoint | Auth / Permission | Description |
|---|---|---|---|
| `GET` | `/api/v1/public/settings` | Public | Safe public school website/locale/admission-form settings |
| `POST` | `/api/v1/auth/login` | Public (`throttle:login`) | SPA session login via mandatory phone, optional email, or login_id |
| `POST` | `/api/v1/auth/token` | Public (`throttle:login`) | Issue Sanctum bearer API token |
| `POST` | `/api/v1/auth/password/reset` | Public (`throttle:login`) | Reset password using identifier + admin-issued reset token |
| `GET` | `/api/v1/auth/me` | Authenticated | Current authenticated user, roles, permissions |
| `POST` | `/api/v1/auth/logout` | Authenticated | Logout / revoke current access token |
| `POST` | `/api/v1/auth/password/change` | Authenticated | Change password (clears forced temporary password state) |
| `POST` | `/api/v1/auth/password/reset-token` | `users.update` | Issue temporary password reset token for offline verification |
| `GET/POST/PUT` | `/api/v1/users` | `users.*` | Manage users, toggle active status, issue temporary password |
| `GET/POST/PUT` | `/api/v1/roles`, `/api/v1/permissions` | `roles.*` | Manage dynamic Spatie roles & permissions |
| `GET` | `/api/v1/audit-logs` | `audit_logs.view` | Paginated audit activity log |
| `GET/PUT/POST` | `/api/v1/settings`, `/api/v1/settings/branding` | `settings.manage` | System settings & logo/seal upload |
| `GET/POST/PUT` | `/api/v1/academic-sessions`, `.../activate`, `.../close` | `sessions.*` | Academic sessions & current session transition |
| `GET/POST/PUT` | `/api/v1/classes`, `.../reorder`, `.../status` | `classes.*` | Dynamic classes, ordering, activation |
| `GET/POST/PUT` | `/api/v1/sections` | `sections.*` | Sections (class-wide or session-scoped) |
| `GET/POST/PUT` | `/api/v1/subjects`, `/api/v1/class-subjects` | `subjects.*` | Subjects & class-session subject assignments |
| `GET/POST/PUT` | `/api/v1/teachers`, `/api/v1/teacher-assignments` | `teachers.*` | Teacher directory profiles & class/section/subject assignments |

## Phase 2 Endpoints
| Method | Endpoint | Auth / Permission | Description |
|---|---|---|---|
| `GET` | `/api/v1/public/admissions/config` | Public | Active classes, session & dynamic admission form config |
| `POST` | `/api/v1/public/admissions/apply` | Public (`throttle:public-forms`) | Submit public admission application + photo/documents |
| `GET` | `/api/v1/admissions`, `/{id}`, `/{id}/pdf` | `admissions.view` | List/filter/view admission applications & official Bangla replica PDF |
| `POST` | `/api/v1/admissions/{id}/review` | `admissions.review` | Move application to under review |
| `POST` | `/api/v1/admissions/{id}/approve` | `admissions.approve` | Atomic approval (student, IDs, enrollment, guardians, portal credentials) |
| `POST` | `/api/v1/admissions/{id}/reject` | `admissions.reject` | Reject application with reason |
| `GET/POST/PUT` | `/api/v1/students`, `/{id}` | `students.*` (or self/verified guardian on `show`) | Student records & profile details |
| `POST` | `/api/v1/students/{id}/status` | `students.transfer` | Transition student status (transfer/withdraw/graduate) preserving history |
| `POST` | `/api/v1/students/{id}/enrollments` | `students.update` | Create session enrollment with roll uniqueness check |
| `POST/PATCH` | `/api/v1/students/{id}/guardians`, `.../verify` | `guardians.manage` | Link and verify student-guardian relationships |
| `POST` | `/api/v1/students/{id}/documents` | `students.update` | Upload private student document |
| `GET` | `/api/v1/guardians`, `/{id}` | `guardians.view` (or self) | Guardian records & verified linked students |

## Phase 3 Endpoints
| Method | Endpoint | Auth / Permission | Description |
|---|---|---|---|
| `GET/PUT` | `/api/v1/payment-methods` | `fees.view` / `fees.configure` | Manual payment methods (Cash default, no online gateway) |
| `GET/POST/PUT` | `/api/v1/fee-types`, `/api/v1/fee-structures` | `fees.view` / `fees.configure` | Dynamic fee types & class/session fee structures |
| `GET/POST` | `/api/v1/fee-assignments` | `fees.view` / `fees.assign` | Assign fees to individual/class/section preventing duplicates |
| `GET/POST/PUT` | `/api/v1/fee-schemes`, `/api/v1/students/{id}/fee-schemes` | `fees.*` | Dynamic Student Fee Concession Schemes, rules & assignment history |
| `GET/POST` | `/api/v1/invoices`, `.../cancel`, `.../pdf` | `invoices.*` (or self/verified guardian on `show`/`pdf`) | Idempotent invoices, snapshot discounts, Bangla PDF |
| `GET/POST` | `/api/v1/payments`, `.../reverse`, `/api/v1/receipts/{id}/pdf` | `payments.*` / `receipts.print` | Cash collection, receipt printing/reprinting, ledger-preserving reversal |
| `GET` | `/api/v1/reports/finance/*` | `reports.view` | Collection, monthly, class-wise, fee-type, due, overdue, discount, cashier, cancelled/reversed reports |

## Phase 4 Endpoints
| Method | Endpoint | Auth / Permission | Description |
|---|---|---|---|
| `GET/POST` | `/api/v1/attendance/statuses` | `attendance.view` / `attendance.manage` | Configurable student attendance statuses |
| `GET/POST` | `/api/v1/attendance/students`, `/api/v1/attendance/staff` | `attendance.*` | Daily bulk attendance & listing with duplicate prevention |
| `POST` | `/api/v1/attendance/students/{id}/correct`, `.../staff/{id}/correct` | `attendance.correct` | Reason-tracked attendance corrections |
| `GET` | `/api/v1/students/{id}/attendance-summary` | Self / Verified Guardian / `students.view` | Student attendance summary & percentage |
| `GET/POST/PUT` | `/api/v1/school-days`, `/api/v1/routine-periods`, `/api/v1/routines` | `routines.*` | Class routine setup, conflict checks, publish, teacher view & PDF |
| `GET/POST` | `/api/v1/academic-events` | Authenticated / `events.manage` | Academic calendar events & holidays |
| `GET/POST` | `/api/v1/exam-types`, `/api/v1/grading-scales`, `/api/v1/exams` | Authenticated / `exams.manage` | Dynamic exam types, GPA scales, exams & dynamic subject components |
| `GET/POST` | `/api/v1/exam-subjects/{id}/marks`, `.../submit`, `.../verify` | `marks.enter`, `marks.verify` | Component-wise marks entry, teacher scoping, submission & verification |
| `POST` | `/api/v1/exams/{id}/calculate`, `.../approve`, `.../publish`, `.../unpublish` | `results.*` | Isolated GPA engine calculation, approval, publication & unpublish audit |
| `GET` | `/api/v1/exams/{id}/results`, `.../tabulation/pdf`, `.../marksheet(/pdf)` | `reports.view` / Self / Verified Guardian | Class tabulation, merit list, individual marksheet JSON & Bangla PDFs |
| `GET/POST` | `/api/v1/promotions/rules`, `.../preview`, `.../execute`, `.../history` | `promotion.*` | Dynamic promotion rules, approved-result preview, transactional promotion & graduation |
| `GET/POST` | `/api/v1/public/{home,pages/*,teachers,academics,routines,notices,gallery,downloads,events,contact}` | Public (`contact` throttled) | Bilingual privacy-safe school website & CMS feeds |
| `GET` | `/api/v1/dashboard`, `/api/v1/portal/{teacher,student,guardian/children*}` | Role-scoped Auth | Admin KPIs, Teacher scoping, Student self-only, Guardian verified-child isolation |
| `GET/POST/PUT` | `/api/v1/cms/{notices,gallery,downloads,pages,contact-messages}` | `notices/gallery/downloads/pages.manage` | CMS administration with safe uploads & audit logging |
| `GET/POST` | `/api/v1/homework`, `.../completions` | `homework.view` / `homework.manage` | Teacher-scoped assignments & completion feedback (no student uploads) |
| `GET/POST` | `/api/v1/library/books`, `.../issues`, `.../return` | `library.view` / `library.manage` | Book catalog, atomic stock issue/return & overdue fines |
| `GET/POST` | `/api/v1/certificates/{templates,issued,issue,cancel,pdf}` | `certificates.*` | Merge-field TC/Testimonial/Character/Completion certificates & Bangla PDF |
| `GET` | `/api/v1/reports/{family}` (`?export=csv`) | `reports.view` / `reports.export` | Unified paginated & CSV-exportable SRS §19.2 Reports Hub (11 families) |
