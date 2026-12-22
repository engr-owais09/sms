# EduCore SaaS — Pilot School & Academy Onboarding Playbook (Go-Live Guide)

**Purpose:** Practical step-by-step runbook for onboarding the first **1–3 controlled pilot institutes** and reconciling live operations over 4 weeks before General Availability (GA).

---

## 1. Pre-Onboarding Data Sheet & CSV Readiness

Collect the following from each pilot institute **before** provisioning their workspace:

| Item | Required Details | Target Tool / Service |
| :--- | :--- | :--- |
| **Institute Profile** | Legal name, subdomain slug (e.g., `abc-school`), type (`school` / `academy` / `hybrid`), branches, city, primary brand color, logo | Onboarding Wizard (`/onboarding`) |
| **Owner Account** | Full name, real email address, strong unique password (delivered securely; never reuse default passwords) | `TenantProvisioningService` |
| **Academic Structure** | Current academic session (`start_date`/`end_date`), classes & sections, subjects, rooms/periods, academy programs/batches | `/academics/setup` |
| **Students CSV** | Admission #, first/last name, DOB, admission date, gender, class/section or batch, guardian name/phone/CNIC | `StudentBulkImportService` (`/students/import`) |
| **Staff CSV** | Name, email, phone, role (`institute_owner`, `principal`, `accountant`, `cashier`, `teacher`, `receptionist`) | `StaffBulkImportService` (`/settings/staff`) |
| **Opening Fee Balances CSV** | Student admission #, prior unpaid arrears amount, as-of date, reference note | `OpeningBalanceImportService` |
| **Attendance Backfill CSV** *(optional)* | Historical daily attendance dates, admission #, status (`present`/`absent`/`late`/`excused`) | `AttendanceBackfillService` |
| **Fee Schedule** | Tuition/exam/lab/transport fee categories, amounts per class/course, due day, late fee rules | `/finance/fee-structures` |

---

## 2. Onboarding Execution Sequence (Per Pilot Tenant)

1. **Provision Tenant & Verify Subdomain**
   - Create the tenant via Super Admin (`/onboarding`) using a real owner email and strong password (no hardcoded defaults).
   - Confirm `https://<slug>.<domain>/` loads the branded tenant portal and `https://<slug>.<domain>/login` authenticates the owner cleanly with host-only cookies.
   - Verify the owner receives **`403 Forbidden`** when trying to access `/super-admin`.

2. **Configure Academic Setup (`/academics/setup`)**
   - Create and mark the active `AcademicSession` (`is_current = true`).
   - Add classes, sections, subjects, campus rooms, and periods (plus academy programs/courses/batches if `academy` or `hybrid`).

3. **Create Staff Accounts & Roles (`/settings/staff`)**
   - Onboard Principal, Accountant, Cashier, and Teachers with least-privilege Spatie team-scoped roles.
   - Verify staff quota limits match the tenant's assigned `subscription_plans` tier.

4. **Import Students & Opening Balances**
   - Upload cleaned Student CSV at `/students/import` (run in batches if > 500 students).
   - Spot-check 5 random students across classes for correct enrollment, masked/unmasked guardian PII, and `dir="ltr"` phone display in Urdu mode.
   - Post opening balances via `OpeningBalanceImportService` and verify the trial balance reconciles against the institute's pre-cutover arrears sheet.

5. **Configure Fees, Vouchers & Test Print (`MT-21`, `MT-22`)**
   - Add fee categories (`TUITION`, `EXAM`, etc.) and class fee structures at `/finance/fee-structures`.
   - Generate 1 test monthly voucher batch at `/finance/vouchers`.
   - Open the A4 3-copy fee voucher (`?format=pdf`), print one physical copy, and verify barcode scannability and Urdu Nastaliq legibility.
   - Open a cashier shift (`/finance/shifts`), record one test payment (`/finance/terminal`), and print an 80mm thermal receipt (`?format=pdf`). *(Void/reverse test payment or use a dedicated sandbox student.)*

6. **Enable Timetable, Attendance & Exams**
   - Build initial weekly timetable slots at `/attendance/timetable`.
   - Verify teachers can open `/attendance/register`, submit attendance, and review student leaves (`/attendance/leaves`).
   - *(If an exam term is active)* schedule papers (`/exams/schedules`), enter sample marks, and verify 1 bilingual A4 Report Card PDF (`MT-23`, `/exams/report-card/{result}?format=pdf`) visually on paper.

7. **Cross-Tenant & Security Smoke Check**
   - With at least 2 pilot tenants live, confirm Tenant A cannot open Tenant B's student, document, invoice, or report-card URLs (`404` / `403`).

---

## 3. Four-Week Pilot Reconciliation Checklist

Run weekly every Friday during the pilot:

- [ ] **Cashier Shift Reconciliation:** Compare every closed shift's blind cash count and system variance against the school's physical cashbook.
- [ ] **Fee Ledger & Trial Balance:** Confirm total billed vouchers − concessions − collected payments = outstanding receivables on `/finance/ledger` (matching manual fee register to the exact rupee).
- [ ] **Maker-Checker Refunds & Expenses:** Verify every expense voucher and refund shows balanced GL entries and separate maker/approver users.
- [ ] **Attendance Accuracy:** Spot-check 2 classes per week comparing `/attendance/register` percentages against paper roll-call registers.
- [ ] **Parent / Student / Teacher Portal UAT:** Confirm real parents/students see only their own records (no cross-student leaks).
- [ ] **Backups & Queue Health:** Confirm daily `educore:backup-database` `.dump` files exist, `failed_jobs` count is `0`, and `GET /health` stayed `200`.

---

## 4. Incident Severity SLA & Rollback Criteria

| Severity | Examples | Target Response | Target Resolution |
| :--- | :--- | :--- | :--- |
| **S1 — Critical** | Cross-tenant data leak, double-entry ledger imbalance, payment misallocation, site/DB outage | **< 30 min** | **< 4–24 hours** (rollback/freeze immediately if data integrity affected) |
| **S2 — Major** | PDF voucher/receipt generation failing, CSV import stuck, login failure for one role | **< 2 hours** | **< 3 business days** |
| **S3 — Minor** | Visual alignment glitch, missing Urdu translation on secondary label | **< 1 business day** | Next scheduled release |

**Immediate Rollback Triggers (GA Hold):**
- Any confirmed cross-tenant leak or RLS bypass (`educore:verify-db-roles` failure).
- Any unbalanced journal entry or duplicate fee voucher generation.
- Sustained `5xx` error rate > 1% or `/health` non-200 for > 2 minutes.

---

## 5. General Availability (GA) Sign-Off Criteria

Before opening self-serve public sign-ups:
- [ ] All 1–3 pilot institutes complete 4 consecutive weeks with reconciled cashbooks, trial balances, and attendance registers.
- [ ] `MT-23` Bilingual A4 Report Card visually inspected on paper with real Urdu + English student names.
- [ ] Production PostgreSQL backup **and scratch restore drill** completed and documented.
- [ ] Staging `k6` load test confirms p95 latency and DB pool stability under expected peak morning attendance / monthly fee generation load.
- [ ] Live SMTP, private S3/R2 bucket, Sentry alerting, and (if enabled) payment/SMS webhooks verified end-to-end.
- [ ] Related checklists: [sms_manual_testing_checklist.md](file:///c:/Users/Consultant%204/Desktop/Owais/Personal/Development/SMS/doc/sms_manual_testing_checklist.md), [production_config_checklist.md](file:///c:/Users/Consultant%204/Desktop/Owais/Personal/Development/SMS/doc/production_config_checklist.md), [pilot_to_ga_plan.md](file:///c:/Users/Consultant%204/Desktop/Owais/Personal/Development/SMS/doc/pilot_to_ga_plan.md).
