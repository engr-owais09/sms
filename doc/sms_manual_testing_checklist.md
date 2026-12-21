# SMS (EduCore SaaS) — Manual Testing & Browser QA Checklist

**Last Updated:** 2026-12-21 (Post Live Browser Acceptance Pass 3)  
**Target Environments:**
- **Central / Super Admin:** `http://127.0.0.1:8000` (`superadmin@educore.test` / `Admin123456!`)
- **Pilot Tenant (Lahore Grammar Pilot Campus):** `http://pilot-lgs.localhost:8000` (`pilot.admin@educore.pk` / `password`)

> **Live Browser Acceptance Status (Pass 1–3):** Executed in live Chrome via Chrome DevTools Protocol (`chrome://inspect/#remote-debugging`) strictly against `127.0.0.1:8000` and `pilot-lgs.localhost:8000`. All tested Sections A–F passed in Pass 2/3. Unchecked items below represent mutating or unseeded flows still covered by PHPUnit (**209/209 passing, 1,593 assertions**). See [final_manual_acceptance_report.md](file:///c:/Users/Consultant%204/Desktop/Owais/Personal/Development/SMS/doc/final_manual_acceptance_report.md).

---

## 1. Authentication, Session & Multi-Tenant Host Isolation

- [x] **MT-01: Super Admin Login (`http://127.0.0.1:8000/login`)** — **PASS (Pass 2)**
  - Redirected cleanly to `/super-admin`; header shows `Tenants`, `Plans`, `Billing`; desktop hamburger hidden at `1366x768`.
- [x] **MT-02: Pilot Tenant Login (`http://pilot-lgs.localhost:8000/login`)** — **PASS (Pass 2)**
  - `.localhost` tenant resolution fixed in `IdentifyTenantBySubdomain.php`. Redirects to `/`, displays `Lahore Grammar Pilot Campus`, hides Super Admin links.
- [ ] **MT-03: Invalid Credentials & Validation Feedback** (Verified in PHPUnit; live browser negative check optional)
- [x] **MT-04: Logout & Cross-Tenant / Privilege Isolation** — **PASS (Pass 2)**
  - Pilot Tenant accessing `/super-admin` received **`403 Forbidden`**; logout redirects cleanly.

---

## 2. Responsive Layout, Navigation & RTL/LTR Bilingual Toggle

- [x] **MT-05: English (LTR) to Urdu (RTL) Switcher** — **PASS (Pass 2 + Pass 3)**
  - `<html lang="ur" dir="rtl">` applied; `Noto Nastaliq Urdu` (`200`) renders cleanly across Central `/?lang=ur` and all 6 Batch 3 tenant modules; guardian phone bidi inversion fixed (`+923001122334`).
- [x] **MT-06: Responsive Viewports (`1366px`, `768px`, `375px`) & Mobile Navigation Drawer** — **PASS (Pass 2 + Pass 3)**
  - `375x812` mobile drawer, `768x1024` tablet drawer (`md:` → `xl:` fix eliminated nav/badge collision), and `1366x768` desktop 8-link bar verified with `Escape` close and zero overflow.

---

## 3. Super Admin Control Plane (`http://127.0.0.1:8000`)

- [x] **MT-07: Tenant Directory, Plans & Billing Pages (`/super-admin`, `/plans`, `/billing`)** — **PASS (Pass 2)**
  - Pages load cleanly. *(Tenant suspend toggle not mutated live to preserve pilot campus state; verified by PHPUnit.)*
- [ ] **MT-08: Onboarding Wizard (`/onboarding`)** — **Page Loads PASS (Pass 2)**; full transactional wizard submission verified in PHPUnit (avoided creating junk tenants live).

---

## 4. Academic Setup & Staff/Role Management (`http://pilot-lgs.localhost:8000`)

- [ ] **MT-09: Academic Setup CRUD (`/academics/setup`)** — Page loads HTTP 200 in EN/UR (Pass 2); full CRUD/deletion guards verified in PHPUnit.
- [ ] **MT-10: Staff & Role Management (`/settings/staff`)** — Page loads HTTP 200 in EN/UR (Pass 2); RBAC/quota/self-lockout guards verified in PHPUnit.

---

## 5. Student Management (`http://pilot-lgs.localhost:8000/students`)

- [x] **MT-11: Student Directory & RTL Phone Rendering (`/students`, `/students?lang=ur`)** — **PASS (Pass 2 + Pass 3)**
  - Directory renders cleanly; `+923001122334` displays left-to-right in Urdu RTL (`666\media_0.png`). *(Interactive PII edit modal verified in PHPUnit.)*
- [ ] **MT-12: New Student Admission (`/students/create`)** — Page loads HTTP 200 (Pass 2); admission & quota enforcement verified in PHPUnit.
- [ ] **MT-13: Student Promotion & Document Management (`/students`)** — Verified in PHPUnit (`Batch31FocusedVerificationTest`).

---

## 6. Attendance, Timetable & Teacher Substitution (`http://pilot-lgs.localhost:8000/attendance/*`)

- [ ] **MT-14: Timetable Builder & Teacher Substitution (`/attendance/timetable`)** — Page loads HTTP 200 in EN/UR (Pass 2); clash/substitution guards verified in PHPUnit.
- [x] **MT-15: Roll Call Register & Leave Console UI (`/attendance/register`, `/attendance/leaves`)** — **PASS (Pass 2 + Pass 3)**
  - Both routes return HTTP `200`; `/attendance/leaves` `+ Submit` button overflow fixed with `min-w-0` (`673\media_0.png`). *(Leave approval attendance sync verified in PHPUnit.)*

---

## 7. Finance Operations, POS, Shifts & Vouchers (`http://pilot-lgs.localhost:8000/finance/*`)

- [x] **MT-16: Fee Structures & Monthly Vouchers (`/finance/fee-structures`, `/finance/vouchers`)** — **PASS (Pass 2 + Pass 3)**
  - Created `TUITION`, `LAB-P3`, `Grade 9 Monthly Tuition 2026`, and invoice `SCH-202612-B1BD3`. Verified sanitized duplicate/validation error messages (zero SQL leak) and instant dropdown refresh without page reload (`706\media_0.png`, `718\media_0.png`).
- [x] **MT-17: Cashier Shifts & POS Terminal (`/finance/shifts`, `/finance/terminal`)** — **PASS (Pass 2)**
  - Opened Shift `#CS-20261221-2C8E` and collected payment generating Receipt `#REC-202612-E0E33`. *(Blind shift closing verified in PHPUnit.)*
- [ ] **MT-18: Expenses, Maker-Checker Refunds & Concessions (`/finance/operations`, `/finance/ledger`)** — Pages load HTTP 200 in EN/UR (`654\media_0.png`, `680\media_0.png`); balanced GL & maker-checker logic verified in PHPUnit.

---

## 8. Examinations & Academy Assessments (`http://pilot-lgs.localhost:8000/exams/*`)

- [ ] **MT-19: Exam Schedules, Marks Entry & Results (`/exams/schedules`, `/exams/marks`, `/exams/results`)** — Pages load HTTP 200 (Pass 2); marks validation/locking verified in PHPUnit.
- [ ] **MT-20: Academy Assessments (`/exams/assessments`)** — Page loads HTTP 200 in EN/UR (Pass 2); bounds/enrollment/publish auth verified in PHPUnit.

---

## 9. Print & PDF Visual Verification (`http://pilot-lgs.localhost:8000`)

- [x] **MT-21: 3-Copy A4 Fee Voucher (`/finance/vouchers/{invoice}/print` & `?format=pdf`)** — **PASS (Pass 2 + Pass 3)**
  - HTML view (`564\media_0.png`) and PDF (`725\media_0.png`, HTTP `200`, `Content-Type: application/pdf`, `inline; filename="Fee_Voucher_SCH-202612-B1BD3.pdf"`) render all 3 copies on 1 landscape A4 page with crisp Urdu Nastaliq & barcode.
- [x] **MT-22: 80mm Thermal POS Receipt (`/finance/payments/{payment}/receipt` & `?format=pdf`)** — **PASS (Pass 2 + Pass 3)**
  - HTML view (`600\media_0.png`) and PDF (`736\media_0.png`, HTTP `200`, `Content-Type: application/pdf`, `inline; filename="Receipt_REC-202612-E0E33.pdf"`) render cleanly on 1 80mm roll page with crisp Urdu & barcode.
- [ ] **MT-23: Bilingual A4 Report Card (`/exams/report-card/{result}` & `?format=pdf`)** — **Automated PDF PASS (`PdfAndFeeStructureRegressionTest`)**
  - Fixed base64 `Noto Nastaliq Urdu` font embedding, `@page { size: A4 portrait; margin: 10mm; }`, and RTL `line-height: 1.95`. Real Chromium `%PDF-` output (EN & UR) and cross-tenant `404` isolation pass in PHPUnit. Interactive Chrome visual inspection on `educore_saas` still awaits seeded exam results if desired.
