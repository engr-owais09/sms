# EduCore — User Manual

**Platform:** EduCore School & Academy Management System  
**Version:** 1.0 (Production Baseline)  
**Supported Languages:** English (LTR) and Urdu (RTL)  
**Themes:** Light Mode and Dark Mode  

---

## 1. Getting Started

### 1.1 Accessing the Right Portal

EduCore uses separate web addresses for platform administration and each school or academy:

| Portal Type | Example URL | Who Signs In Here |
| :--- | :--- | :--- |
| **Platform Administration** | `https://sms.jwonders.com/login` | Super Admin only |
| **Institute Campus Portal** | `https://<institute-code>.sms.jwonders.com/login` | Owner, Principal, Accountant, Cashier, Teacher, Staff, Parents, Students |

> **Note:** Each institute's login session is isolated to its own address. If you try to open another institute's link or the Platform Administration area without access, the system will block the request automatically.

### 1.2 Signing In

1. Open your institute web address and click **Sign In** (or **Sign In to Portal**).
2. Enter your **Email Address** and **Password**.
3. Optionally check **Remember me** on a trusted office computer.
4. Click **Sign In**.

### 1.3 Switching Language & Theme

- **Language Switcher (top bar):** Click **English** (or **EN** on mobile) for Left-to-Right layout, or **اردو** for Right-to-Left Urdu layout.
- **Dark / Light Mode:** Click the moon/sun icon in the top bar to switch between Light and Dark themes.
- **Mobile & Tablet Menu:** On screens narrower than desktop width, click the menu button (three lines) in the top-left corner to open the navigation drawer. Press `Escape` or tap outside to close it.

### 1.4 Account Security & Two-Factor Authentication (2FA)

Every user can manage account security from `/account/password`:

- Update your password.
- Sign out other active devices/browsers.
- Enable, confirm, or disable **Two-Factor Authentication (2FA)** using an authenticator app.

---

## 2. User Roles & Permissions Summary

Access to menus and buttons depends on the role assigned to your account:

| Role | What You Can Do | Restricted From |
| :--- | :--- | :--- |
| **Institute Owner** (`institute_owner`) | Full access to institute settings, staff & roles, activity logs, data exports, academics, students, attendance, finance, exams, and notices | Platform Administration (`/super-admin`) |
| **Principal** (`principal`) | Academics, students, attendance, exam scheduling & result publishing, reports, and viewing fee vouchers | Promoting/suspending Owner accounts, changing fee structures, refund payout |
| **Accountant** (`accountant`) | Fee structures, monthly vouchers, fee collection, cashier shifts, accounts ledger, expenses, refunds, and fee concessions | Academics, staff/role management |
| **Cashier** (`cashier`) | Fee collection counter, opening/closing own shift, printing 80mm receipts, viewing fee vouchers | Editing fee structures, approving refunds, staff/academics |
| **Teacher** (`teacher`) | Teacher Workspace, viewing students, marking attendance, entering draft exam marks, viewing reports | Publishing final results, fee collection, staff/settings |
| **Receptionist** (`receptionist`) | Student directory, new admissions, viewing attendance and fee vouchers | Entering marks, collecting fees, institute settings |
| **Librarian** (`librarian`) | Viewing student directory and academic reports | Marking attendance, finance, exams, settings |
| **Parent / Guardian** (`parent`) | Parent & Guardian Portal: viewing linked children's attendance, fee vouchers, notices, and submitting leave requests | Other students' records and staff menus |
| **Student** (`student`) | Student Portal: read-only attendance summary and campus notices | Other students' records and editing actions |

---

## 3. Onboarding & Academic Setup

### 3.1 Onboarding a New Institute (`/onboarding`)

1. Choose your **Institute Type**: School, Academy / Coaching Center, or Hybrid (School + Academy).
2. Enter your institute name, subdomain code, branch details, and owner credentials (name, email, strong password).
3. Complete the guided steps to create your initial academic session, classes/programs, and fee defaults.

### 3.2 Academic Setup (`/academics/setup`)

Use the five tabs to manage your academic structure:

| Tab | What to Configure |
| :--- | :--- |
| **Sessions** | Create academic sessions (e.g., `2026-2027`) and click **Make Current** to mark the active session. Only one session can be current at a time. Sessions with linked enrollments or timetable entries cannot be deleted. |
| **Classes & Sections** | Add school classes (e.g., `Grade 9`), numeric level, and display order. Add sections (e.g., `Section A`), seating capacity, and class teacher. |
| **Subjects** | Create subjects with unique codes, names, and categories (General, Science, Arts / Humanities, Languages, Technical / CS). |
| **Periods & Rooms** | Configure bell schedule periods (including break/recess periods) and campus rooms/labs with capacities. |
| **Academy Batches** | For academies/hybrid campuses, create **(1) Academy Program**, **(2) Academy Course** (fee in PKR and duration in weeks), and **(3) Rolling Batch** (upcoming / in progress / completed, optional instructor). |

---

## 4. Staff, Roles & Activity Logs

### 4.1 Staff & Roles (`/settings/staff`)

- Fill in **Full Name**, **Email Address**, **Phone Number**, **Initial Password** (minimum 8 characters), **Role**, and **Campus**, then click **Create Staff Account**.
- Update an existing staff member's role from the table when responsibilities change.
- Click **Suspend** to temporarily block a staff member from signing in, or **Activate** to restore access.
- **Built-in Safeguards:**
  - You cannot deactivate or demote your own active account.
  - Non-owners cannot create, promote, or suspend an Institute Owner.
  - Account creation respects your subscription plan's maximum staff limit.

### 4.2 Activity Logs (`/settings/audit-logs`)

Institute Owners can review a chronological log of important system actions (user logins, document downloads, staff updates, and financial records) along with the actor and timestamp.

### 4.3 Full Institute Data Export (`/settings/export`)

Authorized owners can request a downloadable archive of institute data via a time-limited signed link (rate-limited for security).

### 4.4 Campuses & Branches (`/settings/branches`)

Multi-branch institutes can manage all campuses from **Administration → Campuses & Branches**:

- View current branch quota usage (e.g., **1 / 5 Campuses Used**).
- Add a new campus with name, optional campus code (auto-generated if blank), city, phone number, and address.
- Edit details for any existing campus.
- Temporarily deactivate or reactivate secondary campuses.
- **Built-in Safeguards:** The **Main Campus** cannot be deactivated or deleted, campuses with assigned staff or students cannot be deleted, duplicate campus codes are blocked, and branch creation respects your subscription plan's maximum campus limit.

### 4.5 Institute Profile, Billing & Quick Search

- **Institute Settings (`/settings/institute`):** Update institute name, logo, brand color, default language, fee due day, late fee policy, and voucher footer note.
- **Subscription & Billing (`/settings/billing`):** View your active plan, live campus/student/staff quota meters, invoice history, and upload renewal payment proofs (Bank Transfer, JazzCash, Easypaisa, or 1Bill).
- **Global Quick Search (`Ctrl+K` / `Cmd+K`):** Press `Ctrl+K` from any screen to jump directly to pages, students, or fee vouchers.

---

## 5. Student Management

### 5.1 New Admission (`/students/create`)

1. Open **Students → New Admission**.
2. Choose the track (**School** class/section or **Academy** batch).
3. Enter student details (name, date of birth, gender, admission date, B-Form number).
4. Enter guardian details (name, phone number, CNIC). Guardian records are saved for both School and Academy tracks.
5. Submit to save the enrollment. Admissions automatically respect your plan's student capacity limit.

### 5.2 Student Directory (`/students`)

- Search by **student name** or **admission number**, and filter by status (**Active**, **Inquiry**, **Alumni**, **Transferred**, **Dropped**).
- **Edit:** Click **Edit** to update student profile fields or guardian contact details.
- **Promote:** Click **Promote** to move a student to the next academic session/section (Promoted, Retained, or Graduated) or enroll them in an additional Academy Batch.
- **Docs (Document Vault):** Click **Docs** to upload, verify, download (via signed private link), or delete student documents (PDF/JPG/PNG up to 5 MB, such as B-Form / CRC, Birth Certificate, School Leaving Certificate, Medical Record, or Passport Photo).

### 5.3 Bulk Student & Guardian Import (`/students/import`)

1. Download **Template (EN)** or **Template (UR)**.
2. Fill student and guardian rows in CSV format (maximum 2 MB per file). Siblings sharing the same guardian CNIC are linked automatically.
3. Upload the file with **Preview validation only** checked first to inspect any errors or duplicates without saving changes.
4. Once validation is clean, uncheck the preview box and click **Process CSV Import**.
5. Export the full directory anytime via `/students/export`.

---

## 6. Timetable, Attendance & Leave Requests

### 6.1 Timetable & Teacher Substitution (`/attendance/timetable`)

- **Assign Slot:** Select Academic Session, Section, Day, Period, Subject, Teacher, and Room, then click **Assign Slot**. The system automatically blocks teacher, room, and section double-bookings across both school and academy schedules.
- **Daily Teacher Substitution (Proxy):** When a teacher is absent, pick the timetable slot, date, and an available **Substitute Teacher**, then click **Assign Proxy Teacher**. Unavailable teachers, mismatched weekdays, and locked attendance sessions are rejected automatically.

### 6.2 Daily Attendance Register (`/attendance/register`)

1. Choose **Mode** (**School Section** or **Academy Batch**).
2. Select the Section or Batch and **Date**, then click **Load Students**.
3. Click **Mark All Present** for quick entry, then update individual statuses to **Absent**, **Late**, or **Excused** with optional remarks.
4. Click **Save Attendance**.

### 6.3 Student Leave Requests (`/attendance/leaves`)

- **Submit a Leave Request:** Select Student, Leave Type (Sick Leave, Casual Leave, Family / Emergency, Other), Start Date, End Date, and Reason, then click **+ Submit**. Overlapping pending/approved leaves are prevented automatically.
- **Review Requests:** Filter by **Pending**, **Approved**, **Rejected**, or **All Requests**. Click **Approve** to approve and automatically update the student's attendance records for those dates, or **Reject** to decline.

### 6.4 Attendance Reports (`/attendance/analytics`)

- View totals for **Present**, **Absent**, **Late**, and **Excused**.
- Review students below the minimum attendance target and click **Export Low-Attendance CSV** for follow-up calls.

---

## 7. Fee Management, Collection & Accounting

### 7.1 Fee Structures & Categories (`/finance/fee-structures`)

1. Open the **Fee Categories** tab to create fee heads (e.g., `TUITION`, `LAB_FEE`, `EXAM`). Choose a **Category Code**, **Category Name**, and default **Income Account**, then click **Save Fee Category**.
2. Switch to the **Fee Structures** tab to create a class/branch schedule:
   - Enter **Schedule Name** (e.g., `Grade 9 Monthly Tuition 2026`).
   - Select **Target Class** and **Campus / Branch**.
   - Add one or more **Fee Components** using **+ Add Fee Item** and positive PKR amounts.
   - Click **Save Fee Structure**.

### 7.2 Monthly Fee Vouchers (`/finance/vouchers`)

1. Select **Campus / Branch**, **Academic Session**, **Target Class**, **Billing Month (YYYY-MM)**, **Issue Date**, and **Due Date**.
2. Click **Generate Class Vouchers**. Generating twice for the same month will not create duplicate vouchers for students who already have one.
3. In **Recently Generated Vouchers**, click **3-Copy** to view the printable HTML voucher or **PDF** to open the **3-Copy A4 Landscape Fee Voucher PDF** (Bank Copy, Institute Copy, Student Copy with barcode and Urdu/English headers).

### 7.3 Cashier Shifts (`/finance/shifts`)

1. Before collecting cash at the counter, enter **Opening Cash Float (PKR)** and click **Start Cashier Shift**.
2. At the end of your shift, click **Close Shift & Count Cash**.
3. Enter the physical cash notes/denominations (**Physical Cash Count**) and click **Submit Cash Count & Close**.
4. A supervisor verifies the counted cash against expected system collections and clicks **Approve & Close**.

### 7.4 Fee Collection Counter (`/finance/terminal`)

1. Ensure an **Active Shift** is open (or check the warning badge at top right).
2. Scan the voucher barcode / 18-digit PSID, or type a student name / admission number.
3. Review pending vouchers and enter **Amount Received (PKR)**, **Payment Method** (Cash, Bank Transfer, Online / 1Bill / JazzCash, Card Machine, Cheque), and optional **Reference / Slip #**.
4. Check **Record excess as advance fee balance** if the parent is paying in advance.
5. Click **Record Payment & Print Receipt**. Immediately print via **80mm Receipt** or **Download PDF**.

### 7.5 Expenses, Refunds & Fee Concessions (`/finance/operations`)

- **Expenses tab:** Record operational expenses (payee/vendor, amount, Cash / Bank Transfer / Cheque, Expense Account, Payment Account, description). Posted vouchers can be reversed with **Void** if entered in error.
- **Refund Approvals tab (Two-Step Control):**
  1. One user selects the Payment Receipt, amount, and reason, then clicks **Submit Refund Request**.
  2. A **different** authorized user must click **Approve** (or **Reject**) and then **Disburse** to finalize payout. The same person cannot both request and approve their own refund.
- **Fee Concessions tab:**
  1. Create a **Concession Policy** (Percentage `%` or Fixed PKR; rule: Highest Wins, Sum Capped, or Compound).
  2. Grant the policy to a student with validity dates and reason, or click **Revoke** to end it.

### 7.6 Accounts Ledger & Financial Reports (`/finance/ledger`)

- **Trial Balance tab:** Check whether total debits equal total credits (**Accounts Balanced** badge), filter by fiscal year, and click **Export Trial Balance CSV**.
- **Overdue Fees (Defaulters) tab:** Review unpaid overdue balances and click **Export Defaulters CSV**.

---

## 8. Examinations, Results & Academy Assessments

### 8.1 Exam Terms & Date Sheet (`/exams/schedules`)

1. Create an **Exam Term** (name, type: Unit Test / Midterm / Final / Annual, weightage %).
2. Add subject papers with exam date, class, subject, max marks, and passing marks.

### 8.2 Exam Marks Entry (`/exams/marks`)

1. Select **Exam Term**, **Paper / Subject**, and **Section**, then click **Load Students**.
2. Enter **Marks Obtained** (values above max marks are rejected) or tick **Absent**.
3. Add remarks if needed and click **Save & Submit Marks**.

### 8.3 Results & Report Cards (`/exams/results`)

1. Select **Exam Term** and **Section**, then click **Calculate & Publish Results**.
2. Review class ranks, totals, percentages, grades, and Pass/Fail status.
3. Click **View** or **PDF** next to any student to open their bilingual **A4 Portrait Report Card** (English or Urdu RTL depending on the active language).
4. Click **Export Class Results CSV** to download the full class result sheet.

### 8.4 Academy Assessments (`/exams/assessments`)

1. Create a batch assessment (Chapter Test, Mock Exam, Past Paper, or Final Test) with date, max marks, and passing marks.
2. Select the assessment to load enrolled students, enter marks or mark absent, and click **Save & Publish Rankings** to compute automatic merit rankings.

---

## 9. Notice Board & Role Portals

- **Campus Notice Board (`/notices`):** Publish English and optional Urdu notices targeted to **Everyone**, **Parents**, **Students**, or **Staff**.
- **Teacher Workspace (`/portal/teacher`):** Quick access to **Mark Attendance**, **Enter Marks**, and **My Weekly Timetable**.
- **Parent & Guardian Portal (`/portal/parent`):** Switch between linked children, inspect attendance summaries and fee vouchers, read notices, and submit leave requests.
- **Student Portal (`/portal/student`):** Read-only view of personal attendance summary and campus announcements.

---

## 10. Platform Administration (Super Admin Only)

Available only at the central address (`https://sms.jwonders.com/super-admin`):

- **Institutes Dashboard (`/super-admin`):** View total/active/suspended institutes and campuses, onboard new institutes, and suspend or reactivate an institute's access.
- **Subscription Plans (`/super-admin/plans`):** Create, edit, show/hide, or delete unused pricing plans. Supports both **Fixed Package** and **Base Fee + Per-Student Rent** models across Monthly, 1-Year, 2-Year, and 3-Year terms (including intro promo price such as PKR 1 first month, discount %, promo badge, and campus/student/staff limits).
- **Institute Billing (`/super-admin/billing`):** Review **Active Institute Subscriptions** at a glance, assign plans with clear pricing summaries, start 14-day trials, generate billing invoices, and mark invoices paid via 1Link 1Bill, Bank Transfer, JazzCash, Easypaisa, or Card.

---

## 11. Troubleshooting & Common Questions

| Issue | Resolution |
| :--- | :--- |
| Cannot sign in to an institute portal | Confirm you are on `<institute-code>.sms.jwonders.com/login` (not the central `sms.jwonders.com/login`). Passwords are case-sensitive. |
| "No Open Shift" warning at Fee Collection Counter | Open **Cashier Shifts (`/finance/shifts`)**, enter your opening cash float, and click **Start Cashier Shift** first. |
| Cannot approve a refund request you submitted | For financial safety, refund approval requires a **second** authorized staff member (e.g., Principal or Institute Owner). |
| Cannot delete an academic session or subject | Sessions marked **CURRENT** or linked to enrollments/timetable entries cannot be deleted to preserve historical records. |
| PDF voucher/report card shows blank or fails | Check pop-up blockers, verify the invoice/result exists, and contact your administrator if the server reports a PDF error. |
| Duplicate category code message | Each fee category code (e.g., `TUITION`) must be unique within your institute. Pick a different code or reuse the existing category. |
| Upload rejected in Student Documents | Only PDF, JPG, and PNG files up to **5 MB** are accepted. |
| CSV import shows errors | Re-upload with **Preview validation only** checked, fix the reported row numbers in Excel/Sheets, save as UTF-8 CSV, and re-run. |
