# Requirement Clarifications & Approved Changes

**Baseline Specification:** [school_management_system_srs.md](../school_management_system_srs.md) (v1.0)

Per SRS Section 27 ("Any change to scope or business rules must be recorded as a requirement change before implementation"), the following clarifications and approved changes were confirmed by the project owner prior to Phase 0 implementation:

| ID | Date | SRS Reference | Original SRS Statement | Approved Change / Clarification |
|---|---|---|---|---|
| RC-01 | 2026-12-08 | Header / §22.2 | "Inertia.js (preferred for initial implementation)" | **Use Vite + Vue 3 SPA + Laravel REST API (Sanctum)** instead of Inertia.js. All backend endpoints expose versioned REST JSON resources (`/api/v1/...`). |
| RC-02 | 2026-12-08 | §4.4, §7.1, §8.1 | Email/authentication identifiers not explicitly constrained | **Phone number is mandatory; email is optional.** User accounts, admission applicants, and guardians must provide a phone number (`phone` required & unique on `users`). `email` is nullable (`unique` when provided). Login accepts Phone Number, Email (if set), or Student/User ID. |
| RC-03 | 2026-12-08 | §1.1, §21.5 | "Locale: Bengali (bn-BD) with English technical/admin support where needed" | **Bilingual UI (Bangla & English switcher)** across public website, admin panel, and portals; defaults to Bangla on public site and supports configurable default in admin/portals. |
| RC-04 | 2026-12-08 | §4.4, §7.3 step 6 | "Assign guardian relationship and portal account invitation/credentials according to approved account policy." | **Auto-create/link Student and Guardian accounts on admission approval** within the approval transaction, generating admin-viewable temporary credentials with forced password change on first login. |
| RC-05 | 2026-12-08 | §4.1, §25 #13 | "School Admin (if distinct from Super Admin)" | **Distinct `Super Admin` and `School Admin` roles** via Spatie Permission, seeded with Play–Class 10 baseline configuration plus realistic Bangla/English rural school sample data for testing. |
| RC-06 | 2026-12-08 | §7.2, §10.5, §15, §21.3 | Conditional/optional features ("only if implemented / if approved") | **Strict baseline initial release:** Do NOT build student file homework uploads (view assignments + teacher completion tracking only), do NOT build pre-approval admission fee tracking (admission fee invoiced upon approval if configured), do NOT build student advance/credit ledger (strictly invoice-based cash payments), and provide CLI backup/restore scripts & docs (no web backup UI). |
