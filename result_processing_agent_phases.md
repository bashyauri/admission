# Playbook: Implementing Undergraduate Result Processing via AI Coding Agent

This document outlines how to safely and systematically instruct an AI coding agent to implement the entire **Undergraduate Result Processing & Student MIS Extension** in production-safe phases.

> 📌 **SCOPE NOTICE: STRICTLY UNDERGRADUATE (UG)**  
> This result processing playbook, grading framework (NUC 5-point scale), academic standing rules, broadsheets, transcripts, and graduation workflows are **strictly for Undergraduate (UG) students**. Postgraduate (PG) workflows, grading scales, pass marks, and degree classifications are decoupled and must remain completely untouched.

---

## ⚠️ The 4 Golden Rules for Agent-Led Development

AI agents are powerful, but they can suffer from **context drift** or **accidentally break existing code** if asked to do too much at once. When prompting your agent, enforce these constraints:

1. **Strict Scope Boundaries (Undergraduate Only):** All calculation logic, progression rules, broadsheets, statements of results, transcripts, and graduation eligibility checks apply **strictly to Undergraduate students**. Ensure Postgraduate data remains completely isolated and unaffected.
2. **Strict Feature Gating (Feature Flags):** All new tables, routes, and controllers must be inactive for normal users until explicitly enabled via `config/features.php` or `.env`.
3. **Test-Driven Development (TDD):** Instruct the agent to write a Feature/Unit test *before* or *alongside* any new service (e.g., test GPA calculation with mock data before linking to a controller).
4. **No Large Single Tasks:** Do not tell the agent: *"Implement result processing."* Tell it: *"Implement Phase 1, Step 1: Create the migrations and models for the new database tables."*

---

## Overall Phased Roadmap (Undergraduate)

To implement the entire system safely on production, execute the phases in this order:

```mermaid
graph TD
    P1["Phase 1: DB & Versioning Foundation<br/>(COMPLETED)"] --> P2["Phase 2: UG Calculation & Carry-Overs Services<br/>(COMPLETED)"]
    P2 --> P3["Phase 3: Lecturer Result Entry<br/>(COMPLETED)"]
    P3 --> P4["Phase 4: Multi-Level Approval & Academic Board Broadsheets<br/>(COMPLETED)"]
    P4 --> P5["Phase 5: UG Student Portal & Transcripts<br/>(COMPLETED)"]
    P5 --> P6["Phase 6: UG Graduation & Student Academic Status Management<br/>(COMPLETED)"]
    P6 --> P7["Phase 7: Exam Malpractice & Senate Disciplinary Engine<br/>(COMPLETED - UG enforcement + UI verified)"]
    P7 --> P8["Phase 8: Senate Grade Correction System<br/>(🚧 IMPLEMENTATION IN PROGRESS)"]
    P7 --> P9["Phase 9: TALL Stack Performance Optimisation<br/>(✅ COMPLETED)"]
```

---

## Phase 1: Database & Versioning Foundation (✅ COMPLETED)
* **Goal:** Create all database tables, models, and relationships needed for result tracking and course versioning.
* **Risk Profile:** Zero (all additions are brand new tables).
* **Status:** **Completed & Verified** (August 2026)

### Completed Tasks Checklist
- [x] Created `course_versions` migration & model (`CourseVersion.php`)
- [x] Created `course_change_history` migration & model (`CourseChangeHistory.php`)
- [x] Created `course_mappings` migration & model (`CourseMapping.php`)
- [x] Created `user_capabilities` migration & model (`UserCapability.php`)
- [x] Created `results` migration & model (`Result.php`)
- [x] Created `result_gpa_records` migration & model (`ResultGpaRecord.php`)
- [x] Created `result_approvals` migration & model (`ResultApproval.php`)
- [x] Created `carry_over_courses` migration & model (`CarryOverCourse.php`)
- [x] Added course snapshot columns to `registered_courses` table & model
- [x] Established Eloquent relationships across `User`, `Department`, `Course`, `RegisteredCourse`, `DepartmentCourse`
- [x] Migrated cleanly via `php artisan migrate`
- [x] Created & passed automated test suite: `tests/Unit/Phase1DatabaseFoundationTest.php` (5 tests, 19 assertions)

---

## Phase 2: Core Calculations & Carry-Overs Services (✅ COMPLETED)
* **Goal:** Implement the logic that calculates GPA, updates CGPA, automatically registers carry-over courses, manages academic standing, and decoupled level progression (Postgraduate strictly untouched).
* **Risk Profile:** Low (logical service layer).
* **Status:** **Completed & Verified** (August 2026)

### Completed Tasks Checklist
- [x] Implemented `App\Services\GradeCalculationService`:
  - NUC 5-point grading scale (A: 70-100, B: 60-69, C: 50-59, D: 45-49, E: 40-44, F: 0-39).
  - Quality point math ($GP \times Units$).
  - Semester GPA calculation & Cumulative GPA (CGPA) aggregation.
  - Official NUC Class of Degree classification.
  - Automatic persistence to `ResultGpaRecord`.
- [x] Implemented `App\Services\AcademicProgressionService`:
  - Academic standing rules: `PROMOTED` ($CGPA \ge 1.50$), `PROBATION` ($1.00 \le CGPA < 1.50$), `REPEAT` ($CGPA < 1.00$), and `SPILLOVER`.
  - Cap final-year students with uncleared carry-overs at maximum program duration (prevents invalid levels like 500L for 4-year programs).
  - Direct Entry (DE) handling: starting at 200L.
  - Protected postgraduate workflows from undergraduate progression mutations.
- [x] Implemented `App\Services\CarryOverRegistrationService`:
  - Automatic carry-over course recording upon failed results.
  - Active carry-over retrieval filtered by semester.
  - Automatic clearance upon approved retake passing score ($\ge 40$).
  - Credit unit load validation (minimum 15, maximum 24 units).
- [x] Integrated `AcademicProgressionService` with `PaymentService::getUgStudentLevel()`.
- [x] Created & passed automated test suites:
  - `tests/Unit/GradeCalculationTest.php` (5 tests, 26 assertions)
  - `tests/Unit/AcademicProgressionTest.php` (4 tests, 7 assertions)
  - `tests/Unit/CarryOverRegistrationTest.php` (3 tests, 16 assertions)

---

## Phase 3: Lecturer Result Entry (Web Form & CSV Upload) (✅ COMPLETED)
* **Goal:** Let teachers manage allocated courses, enter results individually via a Livewire table, or download a CSV template and upload results in bulk.
* **Risk Profile:** Low (behind new routes under `routes/lecturer.php`).
* **Status:** **Completed & Verified** (August 2026)

### Completed Tasks Checklist
- [x] Created `routes/lecturer.php` mapped via `RouteServiceProvider` with `capability:lecturer` middleware.
- [x] Created `CourseAllocation` model and relationship mapping.
- [x] Implemented `LecturerDashboard` component (`LecturerDashboard.php` & `lecturer-dashboard.blade.php`).
- [x] Implemented `ResultEntry` component (`ResultEntry.php` & `result-entry.blade.php`) with inline CA (0-40) and Exam (0-60) validation.
- [x] Integrated `AcademicSessionService` with session & semester override dropdowns.
- [x] Implemented CSV template download (`ResultTemplateExport.php`) and bulk CSV upload (`ResultImport.php`).
- [x] Implemented submission workflow (`submitAll`) to transition pending results to `submitted` status for each student's assigned coordinator.
- [x] Created test suite: `tests/Feature/LecturerResultEntryTest.php`.

---

## Phase 4: Course Allocations, Multi-Level Approval & Senate Broadsheets (✅ COMPLETED)
* **Goal:** Course Allocation, multi-level approval workflow (Lecturer -> Coordinator -> Exam Officer -> Released), and generating official Departmental / Senate Broadsheets for Academic Board approval.
* **Risk Profile:** Low.
* **Status:** **Completed & Verified** (September 2026)

### Completed Tasks Checklist
- [x] Created `course_allocations` table migration & model (`CourseAllocation.php`).
- [x] Created `CourseAllocationManager` Livewire component (`Admin/CourseAllocationManager.php` and view) for Admin/CIT to allocate department courses to lecturers.
- [x] Added Course Allocation links in `admin-sidebar.blade.php` and `cit-sidebar.blade.php`.
- [x] Implemented Coordinator Result Review component (`CoordinatorResultReview.php` & `coordinator-result-review.blade.php`) with multi-level course inspection, SQL summaries, paginated review, batch approval (`status = 'exam_officer_approved'`), and return/rejection audit actions.
- [x] Added a dedicated Coordinator filter and status label for Exam Officer returns, making returned course batches easy to find and send back to the Lecturer.
- [x] Implemented Exam Officer Result Review component (`ExamOfficerResultReview.php` & `exam-officer-result-review.blade.php`) with institutional grade auditing, batch result release (`status = 'released'`), GPA calculation triggering (`ResultGpaRecord`), and carry-over processing.
- [x] Extended the Exam Officer's existing return-to-Coordinator action to include released UG course results. Returned results are hidden from students, prior carry-over clearances tied to those attempts are reopened, affected UG GPA/progression records are recalculated, and the reason is audited and sent to the Coordinator; PG releases remain unchanged.
- [x] Kept academic progression separate from institutional status: release-time progression records standing and withdrawal recommendations only; only Senate approval through `StudentStatusService` changes official withdrawal status.
- [x] Documented the current partial-failure risk: result status updates precede downstream GPA/carry-over/progression/audit writes. Inspect all affected records before retrying a failed release; make the operation transactional and idempotent as a follow-up.
- [x] Registered routes in `routes/coordinator.php` (`coordinator.result-review`) and `routes/exam_officer.php` (`exam-officer.results-review`).
- [x] Added navigation menu links in `coordinator-sidebar.blade.php` and `exam-officer-sidebar.blade.php`.
- [x] Created and passed `tests/Feature/ResultApprovalWorkflowTest.php` (4 tests) for coordinator approval, return, Exam Officer release, and Exam Officer return.

### Phase 4 Follow-up: Task 4.1 - Result Workflow Email Notifications (IMPLEMENTED; VERIFICATION PENDING)

* **Status:** Workflow-specific in-portal records and queued email prompts are implemented for Lecturer submission/resubmission, Coordinator return/forward, Exam Officer return, and successful handoff confirmations. The notifications page shows recipient-scoped messages and email delivery status, and the scheduled notifications queue worker is configured in `app/Console/Kernel.php`. Focused regression tests and verification in the target deployment remain pending.
* **Implementation:** `ResultWorkflowNotificationService`, `ResultWorkflowNotification`, and `SendResultWorkflowNotificationEmail` persist an idempotent outbox row per event and recipient, then queue mail on the database `notifications` queue. Email failures are recorded without reversing the result transition. `/notifications` displays each user's own updates and supports marking them read. Exam Officer returns clear prior approval stamps so returned work re-enters the Coordinator review queue.
* **Operational requirement:** Configure a database queue worker for the `notifications` queue in each deployment. The existing `jobs` table migration is reused; this feature's migration has not been run automatically.

* **Goal:** Prompt the next responsible staff member when UG results are returned or forwarded, while keeping the portal as the authoritative workflow and notification record.
* **Workflow and recipients:**
  - Lecturer submits a new result sheet: notify the assigned Coordinator that the results are ready for review.
  - Coordinator returns results to Lecturer: notify the responsible Lecturer with the return reason and a secure link to correct and resubmit.
  - Lecturer resubmits a returned result sheet: notify the assigned Coordinator that the corrections are ready for another review.
  - Coordinator approves and forwards results: notify the assigned Exam Officer that the course results are ready for review.
  - Exam Officer returns results: notify the responsible Coordinator with the return reason so they can coordinate correction with the Lecturer.
  - After a successful submission, resubmission, or forward, send the initiating staff member a concise confirmation.
* **Requirements:**
  - Create/update the in-portal notification alongside the workflow transition; use email as an additional prompt, not the source of truth.
  - Send only on actionable handoffs and confirmations. Do not email students about staff workflow changes.
  - Keep messages concise: course, session, semester, required action, return reason where applicable, and an authenticated portal link. Do not include student names, matriculation numbers, marks, or result attachments.
  - Resolve recipients from the existing course/cohort assignment and approval workflow; do not broadcast to unrelated staff.
  - Queue email delivery and make notification dispatch idempotent so retries do not duplicate messages. Record delivery success/failure for authorized staff follow-up.
  - Email delivery failure must not roll back or block a valid result workflow transition; show the authoritative state and in-portal notification regardless.
  - Preserve the existing Lecturer -> Coordinator -> Exam Officer -> Released approval chain and UG/PG isolation.
* **Verification:** Cover recipient resolution and each transition, return reason inclusion, privacy-safe content, duplicate/retry behavior, delivery failure handling, and unchanged approval state transitions.
* **Agent prompt:**
  > *"Implement Phase 4 Follow-up Task 4.1 from `result_processing_agent_phases.md`: add idempotent, queued email prompts and in-portal notifications for result workflow submissions, resubmissions, returns, and handoffs. Notify the assigned Coordinator when a Lecturer submits or resubmits results; notify the Lecturer on Coordinator return; notify the assigned Exam Officer on Coordinator forward; and notify the responsible Coordinator on Exam Officer return. Confirm successful submission/resubmission/forward to the initiating staff member. Include return reasons and secure portal links where relevant, exclude student-identifying information and marks, record delivery outcomes, and do not make email delivery block workflow transitions. Preserve existing authorization, recipient assignment, approval state machine, and UG/PG isolation. Add focused regression coverage."*

### Admission Cohort Population (✅ COMPLETED)
- [x] Populate `academic_details.admission_session` when each student's academic detail is created during admission or import (`AcademicDetailForm.php` & `UgAcademicDetailForm.php`).
- [x] Provide an admin-reviewed backfill queue that derives historical admission sessions from the first two matric-number digits, for example `24...` to `2024/2025` and `25...` to `2025/2026` (`AdmissionSessionSynchronizer.php`).
- [x] Added feature coverage proving coordinator resolution remains cohort-specific across multiple admission sessions (`AdmissionSessionPopulationTest.php`).

### Academic Board & Senate Broadsheet Reporting Deliverables (✅ COMPLETED)
- [x] **Departmental Semester Broadsheet (Master Sheet)**: Implemented via `ResultReportingService::getDepartmentalBroadsheet()` and printable view `resources/views/reports/senate-broadsheet.blade.php` via `SenateBroadsheetController.php`.
- [x] **Course-Level Official Score Sheet**: Implemented via `ResultReportingService::getCourseScoreSheet()`.
- [x] **Senate Summary Report**: Institutional summary of pass/fail statistics and GPA distributions via `ResultReportingService::getSenateSummaryStats()`.
- [x] Created & passed automated test suite: `tests/Unit/ResultReportingServiceTest.php` (2 tests, 17 assertions).

---

## Phase 5: Undergraduate Student Portal & Transcript Generator (✅ COMPLETED)
* **Goal:** Allow undergraduate students to view their released results, print Semester Statements of Results, and generate official NUC-compliant undergraduate transcripts with QR verification.
* **Risk Profile:** Low-Medium (wires to student-facing dashboards).
* **Status:** **Completed**

### Completed Tasks Checklist
- [x] Task 1: Created the `MyResults` student Livewire component displaying released grades organized by Session and Semester for undergraduate students.
- [x] Task 2: Implemented Semester Statement of Result printable slip for undergraduate students.
  - Created `PrintStatementOfResult` controller (UG-only, per-session/semester, 404 on empty results, 403 on PG).
  - Created `resources/views/student/print-statement-of-result.blade.php` — NUC-formatted A4 slip with grading key, GPA/CGPA boxes, signature lines, reference number, and institutional header.
  - Registered route `student.print-statement-of-result` in `routes/student.php`.
  - Added **Print Slip** button to each semester block in `my-results.blade.php` (undergraduate guard).
  - Created & passed `tests/Feature/SemesterStatementOfResultTest.php` (10 tests, 26 assertions).
- [x] Task 3: Implemented `TranscriptService` (`App\Services\TranscriptService`) generating official NUC undergraduate transcripts.
  - Formatted strictly according to NUC undergraduate 5-point grading standards.
  - Displays all registered course attempts chronologically by session and semester, with repeated courses explicitly detected and annotated (`[R]`, attempt count).
  - Calculates semester metrics (TCR, TCP, TQP, SGPA) and running cumulative metrics (CCR, CCP, CQP, CGPA).
  - References departmental maximum registered credit unit ceilings via `DepartmentMaxUnit`.
  - Calculates final academic summary (TCUR, TCUE, TQP, final CGPA, NUC Class of Degree).
  - Created NUC transcript PDF view: `resources/views/transcripts/official.blade.php`.
  - Created `TranscriptController` with routes `student.transcript` (download) and `student.transcript.preview` (stream).
  - Added **Download Transcript** button to `my-results.blade.php`.
- [x] Task 4: Integrated QR Code Markers & Database Verification.
  - Created `transcripts` table and `App\Models\Transcript` model tracking requests and unique verification codes (`TRV-...`).
  - Generated tamper-resistant QR code embedded on transcript PDF.
  - Created public verification endpoint `transcripts.verify` (`GET /transcripts/verify/{code}`) and `TranscriptVerificationController`.
  - Created public verification views: `resources/views/transcripts/verify.blade.php` and `verify-not-found.blade.php`.
  - Automated test suites: `tests/Unit/TranscriptServiceTest.php` (4 tests, 28 assertions) and `tests/Feature/TranscriptTest.php` (6 tests, 20 assertions).

### Phase 5 Follow-up: Task 5.5 — Registered-Course Snapshot Integrity for Results (IMPLEMENTED; TEST EXECUTION PENDING)

* **Goal:** Ensure UG result entry, GPA/quality-point calculation, student result displays, reports, and transcripts preserve the course details that applied when each student registered.
* **Source of truth and fallback order:**
  1. Use the result-attempt snapshot (`results.*_snapshot`) when populated.
  2. Otherwise use the linked student's registration snapshot (`registered_courses.*_snapshot`).
  3. Use the current `student_courses` values only when both historical snapshots are unavailable, to support legacy records.
* **Tasks:**
  - [x] Capture course code, title, units, semester, and level snapshots when UG course registrations are created.
  - [x] Copy registered-course snapshots to new/updated UG result attempts through manual and CSV result entry, preserving existing attempt snapshots.
  - [x] Update GPA, quality-point, student result, statement, course-history, course-form, broadsheet/report, graduation, and transcript paths to prioritize result then registration snapshots, with legacy fallbacks.
  - [x] Add regression coverage showing registered snapshots survive live course edits and are used by GPA calculation; verify new UG registrations capture snapshots.
  - [x] Keep snapshot writes in result entry UG-only; PG and payment workflows were not changed.
  - [x] Do not bulk-fill historical snapshots from current course records.
  - [ ] Run the focused regression test suites and broader affected UG suites.
* **Status:** Implementation and regression tests are in place. Test execution remains pending.
* **Agent prompt:**
  > *"Implement Phase 5 follow-up Task 5.5 from `result_processing_agent_phases.md`. Enforce the registered-course snapshot authority rule in `AGENTS.md`: result-attempt snapshots first, linked registered-course snapshots second, and current `student_courses` data only for legacy records missing both. Cover result entry, GPA/quality-point calculations, student result displays, statements, reports, graduation calculations, and transcripts. Add regression tests for changed live course data and legacy fallback. Preserve UG/PG isolation and do not alter PG or any payment flow. Do not infer or backfill unverified historical snapshot values."*

### Phase 5 Follow-up: Task 5.6 — Carry-Over Retake Registration (IN PROGRESS; RETAKE GPA POLICY PENDING)

* **Goal:** Make outstanding UG carry-overs visible and register eligible retakes during the next applicable course-registration period, without silently enrolling students into a changed or unrelated course.
* **Current behavior:** Releasing a failed result records an uncleared `carry_over_courses` row. It does not create a retake `registered_courses` row or immediately enroll the student. At the next eligible registration period, an institutionally approved Admin course-replacement mapping may be used across departments; otherwise exact offering identity or an individual HOD-approved successor is required.
* **Implementation note:** The UG registration screen now processes outstanding retakes only after `AcademicSessionService` reports a later academic session than the failed session. Exact `DepartmentCourse` identity is used automatically; a HOD-approved successor is required when the original offering cannot be safely used. Do not mark this task complete until the institution confirms retake GPA/CGPA treatment, the migration and regression suites are run, and the department review workflow is verified.
* **Academic-session gate:** The admin's change to the active session in `AcademicSessionService` is the registration-period signal. The processor reads the service directly and will not retake a course in the failed session.
* **Registration timing:**
  - Record the carry-over when the result is officially released.
  - Register the retake at the next eligible registration period when the course is offered and registration is open; do not register it immediately on result release.
  - Make registration idempotent so retries cannot create duplicate retake registrations.
* **Course identity and changed course details:**
  - Preserve the original failed result and original `RegisteredCourse` snapshots unchanged.
  - Resolve the retake against a currently offered course using stable course identity, an institutionally approved Admin replacement mapping, or an explicitly approved HOD successor for an individual carry-over.
  - Never infer equivalence from a matching title or code alone. If there is no unique approved match, or the course is no longer offered, flag it for department review and do not auto-register a substitute.
  - Create a new registration and new result attempt for the retake. Snapshot the approved retake offering's code, title, units, semester, and level onto that new registration/result where supported. Historical output must show the original failed attempt and the new retake according to their own snapshots.
  - If the approved successor course has a different title or unit value, retain the old values on the failed attempt and use the new offering's values on the retake. Do not rewrite history.
* **Load rules and student experience:**
  - Show outstanding carry-overs clearly in the student registration portal as required retakes, distinguish them from ordinary elective choices, and include their units in the applicable semester load.
    - Enforce configured unit limits as a hard cap. If a mandatory retake does not fit, show the affected course and available resolution (remove/adjust other eligible courses, then retry); do not silently omit a carry-over or bypass the limit. HOD course-mapping approval must never override the unit cap.
  - Clearly show when a carry-over is pending department review because its successor offering cannot be safely identified.
* **Policy and safety requirements:**
  - Confirm and implement the institution's approved retake GPA/CGPA treatment when retake units differ from the original attempt. Do not invent a replacement, exclusion, or weighting rule in code.
  - Keep carry-over clearance tied to the approved passing retake result and preserve the original failure and all registration/result history.
  - Keep this feature UG-only. Do not change PG registration, grading, progression, or payment behavior.
* **Implementation and verification checklist:**
  - [x] Failed result release records an outstanding carry-over without immediately registering a retake.
  - [x] A later academic session permits idempotent registration against the same stable offering, with current offering snapshots.
  - [x] Changed title/units retain the original failed registration snapshots and capture new values on the retake registration.
  - [x] Admin course-replacement decisions are effective-session based, auditable, and applied to eligible retakes across departments without changing failed-attempt snapshots.
  - [x] Retired offerings are hidden from new standard registrations while their historical department-course links remain available for records and approved carry-over mappings.
  - [x] Missing/unsafe offerings are flagged for department review; HOD review can approve an explicitly selected department offering with a required audit note.
  - [x] Required carry-overs are shown in the student portal, counted in the load limit, and cannot be removed through the portal while outstanding.
  - [x] Over-limit retakes remain unregistered until there is room under the configured limit; deleting another eligible course retries retake registration. HOD review covers course mapping only and cannot authorize an overload.
  - [x] A released passing retake clears the outstanding carry-over while preserving result and registration rows; PG/payment code paths were not changed.
  - [ ] Confirm the institution's official retake GPA/CGPA treatment, particularly where retake units differ. Existing GPA calculation remains unchanged pending this policy.
  - [x] Run the carry-over, course-registration, HOD authorization, result-entry, and UG/PG isolation regression suites.
  - [x] Apply and verify the new migration in the target database before release.
  - [x] Enforce unit limit as a hard cap in `CourseRegistrationService::registerCourse()` with regression test (`CourseRegistrationUnitLimitTest`).
  - [x] Ensure student transcripts and GPA/CGPA are strictly limited to released results (verified in `TranscriptService`, `GradeCalculationService`).
  - [x] Staff broadsheets are explicitly marked **PROVISIONAL** with workflow stage breakdown when they include unreleased results; a separate `senate-broadsheet.final` route forces released-only for the official Senate broadsheet.
* **Agent prompt:**
  > *"Implement Phase 5 follow-up Task 5.6 in `result_processing_agent_phases.md`. Add UG carry-over retake registration for the next eligible course-registration period. Preserve the failed attempt; match changed courses through stable identity or approved mapping, never title/code alone; route ambiguous matches to department review. Snapshot the approved new offering on the retake registration/result, account for load limits, make processing idempotent, and follow the institution's approved changed-unit GPA/CGPA policy. Add the listed tests. Do not change PG or payment flows, and do not enroll immediately at result release."*

---

## Phase 6: Undergraduate Graduation Processing & Senate Final Degree Approval (COMPLETED)
* **Goal:** Automatically check undergraduate student graduation eligibility, generate the Senate Graduation Broadsheet, produce the Official Graduating/Pass List, and track certificate issuance.
* **Risk Profile:** Low (primarily reports, eligibility evaluation, and certificate logging).
* **Status:** **Completed (including student-status and withdrawal/reinstatement management)**

> **Note:** Phase 6.7 (Student Academic Status, Withdrawal & Reinstatement Management) is completed under Senate-compliant architecture principles. Its reports preserve historical records and keep institutional status separate from academic progression.

### Daily Tasks Breakdown (Token-Efficient Execution):

#### Task 6.1: Database Foundation for Graduation & Certificates (✅ COMPLETED)
* **Scope:** Migrations & Eloquent Models only.
* **Tasks:**
  - [x] Create `graduation_eligibilities` table migration & model (`GraduationEligibility.php`)
  - [x] Create `graduation_lists` & `graduation_list_items` migration & models (`GraduationList.php`, `GraduationListItem.php`)
  - [x] Create `degree_certificates` migration & model (`DegreeCertificate.php`)
  - [x] Establish relationships on `User` and `AcademicDetail`
  - [x] Automated unit test: `tests/Unit/Phase6DatabaseFoundationTest.php` (4 tests, 41 assertions)

#### Task 6.2: Core Graduation Eligibility Engine (`GraduationService`) (✅ COMPLETED)
* **Scope:** Business logic & calculation service layer (strictly backend TDD).
* **Tasks:**
  - [x] Implement `App\Services\GraduationService`:
    - CGPA threshold verification ($\ge 1.00$ / $1.50$) via `GradeCalculationService`
    - Total credit units earned check against program minimums (e.g., 120 / 150 units) and `department_max_units`
    - Compulsory courses clearance: General Studies (GST), SIWES, and Entrepreneurship
    - Uncleared failed courses check (`carry_over_courses`)
    - Persistence to `GraduationEligibility` record
  - [x] Automated unit test suite: `tests/Unit/GraduationServiceTest.php` (10 tests, 49 assertions passed)
* **Agent Prompt:**
  > *"Please implement Phase 6, Task 6.2: Implement App\Services\GraduationService and unit tests in tests/Unit/GraduationServiceTest.php (strictly Undergraduate scope)."*

#### Task 6.3: Exam Officer Graduation Audit & Clearance UI (✅ COMPLETED)
* **Scope:** Exam Officer / Academic Affairs Livewire interface.
* **Tasks:**
  - [x] Create `GraduationAudit` Livewire component (`app/Http/Livewire/ExamOfficer/GraduationAudit.php` & blade view)
  - [x] Session, Department, and Level filters with "Run Cohort Audit" batch action
  - [x] Eligibility audit grid showing status badges, breakdown of deficiencies, and final CGPA
  - [x] Batch clearance action to stage cleared students into the official `GraduationList`
  - [x] Route registration in `routes/exam_officer.php` & sidebar link in `exam-officer-sidebar.blade.php`
  - [x] Feature test: `tests/Feature/GraduationAuditTest.php`
* **Agent Prompt:**
  > *"Please implement Phase 6, Task 6.3: Create the Exam Officer Graduation Audit Livewire component and routes to audit final-year students and approve eligible graduands."*

#### Task 6.4: Senate Graduation Broadsheet (Final Degree Master Sheet) (✅ COMPLETED)
* **Scope:** Printable / Exportable official Broadsheet for Senate degree conferment.
* **Tasks:**
  - [x] Implement Senate Graduation Broadsheet generator in `ResultReportingService` / controller
  - [x] Create printable A3/A4 landscape view: `resources/views/reports/senate-graduation-broadsheet.blade.php`
  - [x] Include student metrics: Matric No, Name, Entry Year, Grad Session, Total Units Earned, CQP, Final CGPA, Class of Degree
  - [x] Include institutional summary statistics box (Graduand count by NUC Class of Degree)
  - [x] Print, PDF, and CSV export capabilities
  - [x] Feature test: `tests/Feature/SenateGraduationBroadsheetTest.php`
* **Agent Prompt:**
  > *"Please implement Phase 6, Task 6.4: Implement the Senate Graduation Broadsheet view and export controller for degree conferment approval."*

#### Task 6.4.B: Cohort Progression Master Broadsheet & Carry-Over Audit Ledger (✅ COMPLETED)
* **Scope:** Printable / Exportable official multi-session Broadsheet for an entire admission cohort (100L -> 400L/500L), detailing session GPAs, cumulative CGPA progression, and an explicit Carry-Over Incurred vs. Cleared Resolution Ledger.
* **Tasks:**
  - [x] Implement `getCohortProgressionBroadsheet()` in `ResultReportingService`
  - [x] Create `CohortProgressionBroadsheetController` with printable view and streamed CSV export
  - [x] Create printable A3/A4 landscape view: `resources/views/reports/cohort-progression-broadsheet.blade.php`
  - [x] Include session progression metrics ($TCR$, $TCP$, session $GPA$, running $CGPA$) and full carry-over audit trail (incurred session/score, retake session/score, cleared date, status badge)
  - [x] Include institutional cohort summary statistics (Clean progression, all cleared, active deficiencies)
  - [x] Integrate navigation buttons in Exam Officer Hub 3 and Coordinator Result Review panel
  - [x] Register routes in `routes/exam_officer.php` & `routes/coordinator.php`
  - [x] Feature test: `tests/Feature/CohortProgressionBroadsheetTest.php`
* **Agent Prompt:**
  > *"Please implement Task 6.4.B: Implement the Cohort Progression Master Broadsheet (All Sessions & Carry-Over Audit) with print view, CSV export, and dashboard integration."*


#### Task 6.5: Official Senate Graduating Pass List & NYSC Mobilization Export
* **Scope:** Senate Pass List publication document & NYSC mobilization export.
* **Tasks:**
  - [x] Create publication-formatted Senate Pass List view: `resources/views/reports/senate-pass-list.blade.php` (grouped by Class of Degree)
  - [x] Create NYSC Mobilization export (`NyscMobilizationExport.php`) in standard NYSC data format
  - [x] Add download actions to Exam Officer graduation panel
  - [x] Feature test: `tests/Feature/GraduatingPassListTest.php`
* **Agent Prompt:**
  > *"Please implement Phase 6, Task 6.5: Implement the Senate Official Pass List printable view and NYSC Mobilization CSV/Excel export."*

#### Task 6.6: Degree Certificate Generation & Collection Tracking (✅ COMPLETED)
* **Scope:** Certificate serial number generation, collection logging, and student clearance widget.
* **Tasks:**
  - [x] Automatic generation of unique Certificate Serial Numbers upon Senate degree approval
  - [x] Admin/Exam Officer Certificate Management interface (`ManageCertificates.php`) to log collection date, recipient ID, and certificate status
  - [x] Student portal integration: Graduation clearance and certificate readiness badge on `MyResults` / dashboard
  - [x] Feature test: `tests/Feature/CertificateManagementTest.php` (7 tests, 25 assertions)
* **Agent Prompt:**
  > *"Please implement Phase 6, Task 6.6: Implement Degree Certificate tracking, serial generation, collection logging, and student graduation clearance badge."*

#### Task 6.7: Student Academic Status, Withdrawal & Reinstatement Management (✅ COMPLETED)
* **Goal:** Implement Senate-compliant student status management with auditable withdrawal/reinstatement workflows, academic progression history tracking, and proper separation of academic performance from institutional decisions.
* **Risk Profile:** Low (additive tables and service layer with proper governance workflows).
* **Status:** **Completed (Tasks 6.7.1–6.7.10; disciplinary status audit integration completed in Phase 7.2)**

### Design Principles
The system must follow these governance rules:
- Academic progression is not the same as withdrawal
- A recommendation is not an official withdrawal
- Senate-approved status changes must be auditable
- Historical academic records must never disappear because of withdrawal
- Withdrawal must be session/semester aware
- Reinstatement must create a new historical event, not erase withdrawal history
- PG workflows remain untouched
- Disciplinary suspension/expulsion remains separate from ordinary academic withdrawal
- Institutional regulations determine withdrawal thresholds
- No withdrawal rule should be inferred merely from a CGPA unless the approved regulation says so

### Daily Tasks Breakdown:

#### Task 6.7.1: Academic Status Foundation (Database & Models)
* **Scope:** Migrations & Eloquent Models only.
* **Tasks:**
  - [x] Create `academic_progression_records` table migration & model (`AcademicProgressionRecord.php`)
    - Fields: `user_id`, `academic_detail_id`, `academic_session`, `semester`, `level`, `cgpa`, `standing`, `withdrawal_recommended`
    - Purpose: Track academic progression history independent of institutional decisions
  - [x] Create `student_status_records` table migration & model (`StudentStatusRecord.php`)
    - Fields: `user_id`, `academic_detail_id`, `status`, `status_type`, `reason_code`, `reason`, `academic_session`, `semester`, `effective_date`, `end_date`, `senate_reference`, `senate_decision_date`, `senate_decision`, `reinstatement_eligible`, `processed_by`, `notes`
    - Purpose: Track actual institutional decisions (withdrawal, reinstatement, etc.)
  - [x] Create PHP enums: `StudentStatus`, `StudentStatusType`, `AcademicActivity`
    - `StudentStatus`: ACTIVE, VOLUNTARY_WITHDRAWAL, ACADEMIC_WITHDRAWAL, MEDICAL_WITHDRAWAL, SUSPENDED, EXPELLED, REINSTATED
    - `StudentStatusType`: ACADEMIC, VOLUNTARY, MEDICAL, DISCIPLINARY
    - `AcademicActivity`: COURSE_REGISTRATION, SCHOOL_FEES, EXAM_REGISTRATION, RESULT_PROCESSING, GRADUATION
  - [x] Establish relationships on `User` and `AcademicDetail`
  - [x] Create historical status query scopes
  - [x] Automated unit test: `tests/Unit/Phase67StatusFoundationTest.php`
*Agent Prompt:*
  > *"Please implement Phase 6, Task 6.7.1: Create the academic progression records and student status records tables with proper enums, relationships, and unit tests."*

#### Task 6.7.2: Withdrawal Eligibility Engine (✅ COMPLETED)
* **Scope:** Business logic & calculation service layer (strictly backend TDD).
* **Tasks:**
  - [x] Extend `AcademicProgressionService` with `evaluateWithdrawalEligibility()` method
    - Rule-driven evaluation (no hard-coded CGPA < 0.50 until institutionally confirmed)
    - Consecutive probation tracking
    - Maximum residency checks using existing programme duration logic
    - Registration/non-registration pattern analysis
    - Configurable institutional rules via configuration file
  - [x] Returns structured assessment: `['eligible' => bool, 'reason_code' => string, 'reason' => string, 'standing' => string]`
  - [x] Integration with existing `determineAcademicStanding()` method
  - [x] Automated unit test suite: `tests/Unit/WithdrawalEligibilityTest.php` (14 tests, 47 assertions)
*Agent Prompt:*
  > *"Please implement Phase 6, Task 6.7.2: Extend AcademicProgressionService with rule-driven withdrawal eligibility evaluation that supports configurable institutional policies and returns structured assessments."*

#### Task 6.7.3: Senate Withdrawal Workflow Service (✅ COMPLETED)
* **Scope:** Service layer with Senate governance workflow.
* **Tasks:**
  - [x] Create `App\Services\StudentStatusService`:
    - `evaluateAcademicWithdrawal()` - Assessment gateway
    - `createWithdrawalRecommendation()` - Create recommendation records
    - `submitForSenate()` - Submit to Senate workflow
    - `approveWithdrawal()` - Senate approval processing
    - `rejectWithdrawal()` - Senate rejection processing
    - `processVoluntaryWithdrawal()` - Handle voluntary requests
    - `processMedicalWithdrawal()` - Handle medical cases
    - `getCurrentStatus()` - Get current authoritative status
    - `getStatusHistory()` - Get complete status timeline
    - `isAcademicallyActive()` - Activity status check
    - `isEligibleForReinstatement()` - Reinstatement eligibility check
  - [x] Implement Senate workflow states: WITHDRAWAL_RECOMMENDED → PENDING_SENATE → SENATE_APPROVED/REJECTED
  - [x] Senate reference validation and format checking
  - [x] Effective date handling with session awareness
  - [x] Automated unit test suite: `tests/Unit/StudentStatusServiceTest.php` (42 tests, 101 assertions)
*Agent Prompt:*
  > *"Please implement Phase 6, Task 6.7.3: Create StudentStatusService with complete Senate withdrawal workflow including recommendation, approval, rejection, and status history management."*

#### Task 6.7.4: Academic Activity Enforcement Gate
* **Scope:** Central activity authorization gate integration. (✅ COMPLETED — September 2026)
* **Tasks:**
  - [x] Implement `StudentStatusService::canPerformAcademicActivity($student, $activity)`; keep Phase 6.7 rules UG-only
  - [x] Integrate with `CourseRegistrationService` and Livewire - block new registrations and changes, show current status messaging
  - [x] Integrate with `PaymentService` - block UG school-fee invoice requests before contacting Remita
  - [x] No exam registration workflow currently exists; the centralized gate supports `EXAM_REGISTRATION` for future integrations
  - [x] Integrate with graduation eligibility, clearance, and graduation-list staging in `GraduationService`
  - [x] **Historical Preservation Rules:**
    - [x] Allow viewing old results, transcripts, payments, payment reconciliation
    - [x] Block new registration, fee invoices, course registration, graduation processing
  - [x] Feature test suite: `tests/Feature/ActivityEnforcementTest.php`
*Agent Prompt:*
  > *"Please implement Phase 6, Task 6.7.4: Create centralized academic activity enforcement gate that integrates with existing services while preserving historical data access for withdrawn students."*

#### Task 6.7.5: Reinstatement Workflow (✅ COMPLETED — September 2026)
* **Scope:** Senate-approved reinstatement process.
* **Tasks:**
  - [x] Extend `StudentStatusService` with `requestReinstatement()`, `processReinstatement()`, and `determineReinstatementLevel()`
  - [x] Implement ordered Department → Faculty → Senate review, with approval and rejection outcomes
  - [x] Append a distinct final status event while preserving the historical withdrawal record
  - [x] Use existing academic progression logic to determine return level and next academic session
  - [x] Validate Senate reference for each Senate decision
  - [x] Feature test: `tests/Feature/ReinstatementWorkflowTest.php` (4 tests, 16 assertions)
*Agent Prompt:*
  > *"Please implement Phase 6, Task 6.7.5: Create Senate-approved reinstatement workflow that preserves complete withdrawal history and uses academic progression logic to determine correct reinstatement level."*

**October 2026 extension — delegated individual reinstatement:**
- [x] Add the `student_status.reinstate_on_behalf_of_senate` capability for a designated staff officer (assignable to an Exam Officer and department scoped).
- [x] Allow a capability holder to immediately record a single student's Senate-authorized reinstatement even when the withdrawal's `reinstatement_eligible` flag is false.
- [x] Require a valid Senate reference, decision date, and reason; preserve the withdrawal and append an auditable reinstatement event.
- [x] Use academic progression logic for return-level/session placement; reject active/non-withdrawn students and duplicate open reinstatement requests.
- [x] Keep this capability independent from the normal Department → Faculty → Senate request workflow and enforce it server-side.

#### Task 6.7.6: Senate Withdrawal Reporting
* **Scope:** Senate-compliant withdrawal ledger and reports. (✅ COMPLETED — September 2026)
* **Tasks:**
  - [x] Extend `ResultReportingService` with the withdrawal ledger, Senate compliance, departmental summary, and reinstatement tracking methods
  - [x] Create the filterable withdrawal ledger at `resources/views/reports/withdrawal-ledger.blade.php`
    - Columns: Matric No, Student, Programme, Type, Session, Effective Date, Senate Ref, Reinstatement
    - Filters: Academic Session, Department, Programme, Withdrawal Type, Status, Date Range, Reinstatement Eligibility, Senate Reference
  - [x] Add statistics by session, withdrawal type, department, Senate decision, and reinstatement outcome
  - [x] Add print, PDF, and CSV export capabilities under Exam Officer routes
  - [x] Feature test: `tests/Feature/WithdrawalReportingTest.php` (4 tests, 24 assertions)
*Agent Prompt:*
  > *"Please implement Phase 6, Task 6.7.6: Create Senate-compliant withdrawal reporting including withdrawal ledger, Senate reports, and statistical analysis with export capabilities."*

#### Task 6.7.7: Transcript & Result Integration (✅ COMPLETED — September 2026)
* **Scope:** Official transcript annotation and result reporting cleanup.
* **Tasks:**
  - [x] Extend `TranscriptService` to display Senate-approved withdrawal annotation:
    - STATUS: withdrawal status and current/historical indicator
    - SESSION: Academic session and effective date of withdrawal
    - SENATE REF: Senate reference number
    - CGPA at withdrawal point
  - [x] **Remove** duplicated CGPA-based withdrawal calculation from `ResultReportingService`
    - Use authoritative Senate-approved status from `StudentStatusService`
  - [x] Update broadsheet generation to use database status instead of CGPA calculation
  - [x] **Historical Result Preservation:**
    - Ensure withdrawn students' historical results remain visible
    - Ensure transcripts show complete academic history up to withdrawal point
  - [x] Feature test: `tests/Feature/TranscriptWithdrawalIntegrationTest.php`
*Agent Prompt:*
  > *"Please implement Phase 6, Task 6.7.7: Integrate withdrawal status into transcripts, remove duplicated CGPA-based withdrawal calculations from ResultReportingService, and ensure historical result preservation."*

#### Task 6.7.8: Security & Audit Infrastructure
* **Scope:** Authorization policies and immutable audit trail. (WITHDRAWAL, REINSTATEMENT, AND DISCIPLINARY SUSPENSION/EXPULSION PATHS COMPLETED — September 2026.)
* **Tasks:**
  - [x] Create `StudentStatusPolicy` and server-side gates for status access and changes
    - Admins and explicitly granted `student_status.*` capabilities may act
    - Department-scoped capabilities are limited to students in that department
    - HOD role alone does not grant status-change authority
  - [x] Implement immutable audit trail around existing status decisions:
    - Record: student, action, old status, new status, reason, user, timestamp, IP/device, Senate reference
    - Apply to: Withdrawal recommendation/submission/approval/rejection, voluntary/medical withdrawal, and reinstatement request/review/decision
    - Audit entries reject model updates/deletes and are written in the same transaction as each decision
  - [x] Enforce Senate reference formats on status workflows that accept a reference
  - [x] Prevent unauthorized status changes through service-level Gate authorization
  - [x] Extend the existing admin capability-management page to grant/revoke individual `student_status.*` capabilities with department scope; audit-trail viewing remains institution-wide and wildcard grants are rejected
  - [x] Add dedicated status audit storage; no existing audit subsystem was available
  - [x] Security test suite: `tests/Feature/StatusSecurityTest.php`
  - [x] Add audit hooks for suspension/expulsion through the Phase 7.2 disciplinary status mutation workflow in `StudentStatusService` and its immutable audit trail.
*Agent Prompt:*
  > *"Please implement Phase 6, Task 6.7.8: Create authorization policies and immutable audit trail for Senate status decisions with proper role restrictions and Senate reference validation."*

#### Task 6.7.9: Full Integration Tests
* **Scope:** Comprehensive end-to-end testing scenarios.
* **Tasks:**
  - [x] Active student baseline test (`ActivityEnforcementTest::test_active_student_can_perform_all_academic_activities`)
  - [x] Academic withdrawal recommendation test (`StatusSecurityTest::test_capabilities_are_action_specific_and_status_decisions_are_audited`)
  - [x] Senate rejection workflow test (`StatusSecurityTest::test_senate_rejection_is_audited_with_its_reference`)
  - [x] Senate approval workflow test (`StatusSecurityTest::test_capabilities_are_action_specific_and_status_decisions_are_audited`)
  - [x] Voluntary withdrawal test (`StudentStatusLifecycleIntegrationTest::test_senate_approved_voluntary_withdrawal_changes_activity_and_writes_audit`)
  - [x] Medical withdrawal test (`StudentStatusLifecycleIntegrationTest::test_senate_approved_medical_withdrawal_changes_activity_and_writes_audit`)
  - [x] Reinstatement workflow test (`ReinstatementWorkflowTest`)
  - [x] Withdrawal after results processing test (`TranscriptWithdrawalIntegrationTest::test_only_senate_approved_withdrawal_is_annotated_and_reported_while_history_remains`)
  - [x] Withdrawal before registration test (`ActivityEnforcementTest::test_course_registration_service_blocks_a_direct_registration_for_withdrawn_student`)
  - [x] Pending payment after withdrawal test (`StudentStatusLifecycleIntegrationTest::test_existing_pending_payment_remains_available_in_history_after_withdrawal`)
  - [x] Historical transcript after withdrawal test (`TranscriptWithdrawalIntegrationTest::test_only_senate_approved_withdrawal_is_annotated_and_reported_while_history_remains`)
  - [x] Attempted new registration after withdrawal test (`ActivityEnforcementTest::test_course_registration_service_blocks_a_direct_registration_for_withdrawn_student`)
  - [x] Attempted new invoice after withdrawal test (`ActivityEnforcementTest::test_payment_service_blocks_before_sending_a_remita_invoice_request`)
  - [x] PG student isolation test (`ActivityEnforcementTest::test_postgraduate_payment_is_not_blocked_by_ug_status_enforcement`)
  - [x] Senate reference validation test (`StatusSecurityTest::test_senate_reference_validation_rejects_malformed_values`)
  - [x] Activity enforcement gate test (`ActivityEnforcementTest::test_withdrawn_student_is_blocked_from_all_academic_activities`)
*Agent Prompt:*
  > *"Please implement Phase 6, Task 6.7.9: Create comprehensive integration test suite covering all withdrawal, reinstatement, and Senate workflow scenarios including edge cases and PG isolation."*

#### Task 6.7.10: Withdrawal, Senate & Status Management UI
* **Scope:** Web UI/UX integration only. Backend services, policies, and status rules remain authoritative.
* **Tasks:**
  - [x] Create an authorized Admin/Officer Withdrawal Management interface:
    - Search by matric number/name
    - Display current authoritative status
    - Display relevant academic progression summary
    - Select withdrawal/recommendation type
    - Capture reason and reason code
    - Select academic session and semester
    - Set effective date
    - Capture Senate reference/decision information where applicable
    - Set reinstatement eligibility
    - Add notes/supporting information
    - Require explicit confirmation before consequential actions
  - [x] Create Withdrawal Recommendation / Submission interface:
    - Show recommendation details before submission
    - Show current workflow state
    - Prevent unauthorized users from submitting or approving
    - Display validation and audit information
  - [x] Create Senate Withdrawal Decision dashboard:
    - List pending Senate decisions
    - Filter by session, department, programme, withdrawal type, and date
    - View complete student/status history before decision
    - Approve or reject with required decision metadata
    - Require Senate reference where institutional policy requires it
    - Record decision date and authorized officer
    - Do not allow UI actions to bypass server-side authorization
  - [x] Create Reinstatement Management interface:
    - List reinstatement requests
    - Display original withdrawal record and history
    - Show relevant progression/registration history
    - Process Department/Faculty review where applicable
    - Submit to Senate
    - Approve/reject with required reference and decision metadata
    - Create a new REINSTATED status event without modifying historical withdrawal records
  - [x] Create Student Status Overview / History UI:
    - Current authoritative status
    - Chronological status timeline
    - Academic session/semester
    - Effective dates
    - Senate references
    - Decision information according to permissions
    - Reinstatement eligibility
    - Audit information according to permissions
  - [x] Integrate status indicators into Result Entry and Result Review:
    - Keep historically relevant students visible
    - Clearly mark officially withdrawn students
    - Prevent new result entry when backend rules prohibit it
    - Preserve previously entered/approved results
    - CSV/Excel imports must skip ineligible withdrawn students with an informational warning rather than crash or silently discard the record
  - [x] Integrate withdrawal status into Broadsheets and official reports:
    - Show `WITHDRAWN FROM PROGRAMME` or `WITHDRAWN FROM UNIVERSITY` where appropriate
    - Show withdrawal session/effective date where appropriate
    - Show Senate reference where appropriate
    - Preserve the student's row in the withdrawal session's broadsheet for auditability
    - Exclude a student whose latest Senate-approved status is withdrawal from earlier-session broadsheets; include again if a later Senate-approved reinstatement is effective by the report session
  - [x] Integrate Student Portal status UI:
    - Show a clear professional withdrawal/status banner
    - Explain effective session/date
    - Keep historical results, transcript, and payment history accessible
    - Disable unavailable new academic actions
    - Restore appropriate active UI after reinstatement
  - [x] Add UI states:
    - Loading states
    - Empty states
    - Validation messages
    - Confirmation dialogs
    - Success/error notifications
    - Permission-aware action visibility
    - Clear disabled states
    - No raw exception/database messages to end users
  - [x] Add UI/feature tests covering authorized and unauthorized actions.
*Agent Prompt:*
  > *"Please implement Phase 6, Task 6.7.10: Integrate the student status, withdrawal, Senate decision, reinstatement, result-entry, broadsheet, and student-status workflows into the existing web UI using the application's current Livewire/Blade/Filament conventions. Provide authorized withdrawal management, Senate approval/rejection, reinstatement management, status history, result-entry/review indicators, broadsheet status presentation, and student-facing status messaging. All UI restrictions must be backed by server-side authorization and the existing StudentStatusService. Do not change the Lecturer → Coordinator → Exam Officer result approval workflow."*

### Phase 6.7 UI Acceptance Criteria
- [x] Authorized officers can view a student's authoritative current status before taking action.
- [x] Withdrawal recommendations and Senate decisions are clearly separated.
- [x] Senate approval/rejection requires the appropriate authorization and decision metadata.
- [x] Reinstatement creates a new historical event and never erases the original withdrawal.
- [x] Result Entry and Result Review clearly distinguish withdrawn students without removing historical records.
- [x] CSV/Excel result imports handle withdrawn/ineligible students safely with informational warnings.
- [x] Official broadsheets preserve required withdrawn-student information.
- [x] Students retain access to historical academic records after withdrawal.
- [x] Existing active-student workflows remain stable.
- [x] PG workflows remain unaffected.
- [x] UI restrictions are backed by server-side authorization and service-level validation.
- [x] The existing Lecturer → Coordinator → Exam Officer → Released result workflow remains unchanged.

### Architecture Summary
The authoritative result-processing approval workflow remains:

**Lecturer → Coordinator → Exam Officer → Released**

Withdrawal/status management is a separate institutional-status workflow. It may restrict future academic activity and annotate/report historical records, but it must not replace or alter the result approval chain.

This implementation follows the principle: **Build withdrawal as an auditable, Senate-authorized, session-aware student-status history layered on top of the existing academic progression engine—not as a single `academic_details.status` field or an automatic CGPA-triggered deletion/blocking mechanism.**

### Integration with Phase 7
Phase 6.7 establishes the reusable student status infrastructure that Phase 7 (Disciplinary Enforcement) will consume for suspension, expulsion, and disciplinary sanctions, preventing duplicate architecture.

---

## Phase 7: Examination Malpractice & Senate Disciplinary Enforcement Engine (✅ COMPLETED - UG enforcement, sanctions UI, and verification in place)
* **Goal:** Provide a centralized, statutory disciplinary ledger for the Exam Officer and Senate Disciplinary Committee (SDC) to enforce penalties (Course Cancellation, Repeat Session, Suspension, Expulsion), automatically lock progression levels, register carry-overs, and enforce graduation blocks.
* **Risk Profile:** Medium (disciplinary outcomes can affect official results, progression, institutional status, and graduation; changes must be auditable and appealable).
* **Status:** **Completed and verified — UG-only implementation**

### Integration Contract with Phase 6.7
Phase 7 is a separate disciplinary case and sanction workflow. It must reuse Phase 6.7's authoritative status and activity-enforcement infrastructure where the sanction changes institutional student status:
- `DisciplinaryActionService` owns misconduct case details, sanction lifecycle, appeal decisions, and sanction-specific effects.
- `StudentStatusService` owns authoritative institutional status events. Approved suspension or expulsion must be recorded through this service as `StudentStatus::SUSPENDED` or `StudentStatus::EXPELLED` with `StudentStatusType::DISCIPLINARY`, including an audit event; do not create a second status field or an independent registration/payment lock for these sanctions.
- `StudentStatusService::canPerformAcademicActivity()` remains the shared enforcement gate for academic activity. Extend or integrate it deliberately for the applicable effective dates and sanction scope; do not add competing checks to individual controllers or views.
- Course cancellation and repeat-session sanctions remain disciplinary/progression outcomes. Use the appropriate result and `AcademicProgressionService` responsibilities without turning either service into a general disciplinary ledger.
- Preserve historical results, transcripts, and payment history. Any sanctioned result outcome must retain the original result and a complete, reversible audit record so an appeal can restore the prior outcome.
- Phase 7 is approved as UG-only for the initial implementation. PG rules and payment flows remain unchanged; any scope expansion requires separate approval and impact review.
- Use server-side authorization, immutable audit records, and institutional Senate-reference validation for every sanction and appeal decision.

### Sanctions Covered by Architecture:
1. **Course Paper Nullification:** Record the Senate-sanctioned outcome as an auditable adjustment to the affected course result and feed the authoritative outcome into `CarryOverRegistrationService`. Preserve the original result and make the adjustment reversible if an appeal is upheld.
2. **Repeat the Session:** Apply the sanctioned repeat outcome through `AcademicProgressionService`; retain the student at the current level for the next session and apply the approved repeat curriculum rules.
3. **Rustication / Suspension (1-2 Semesters / 1 Session):** Create a time-bounded disciplinary status event through `StudentStatusService`. The shared activity gate enforces the approved restrictions for the effective period; historical read access remains available.
4. **Expulsion:** Create an audited disciplinary status event through `StudentStatusService` and enforce the approved permanent academic and graduation restrictions through shared authorization/enforcement. Preserve access to historical records; do not directly deactivate the account or terminate sessions in a way that erases the audit trail or blocks lawful record access without an approved policy.

### Tasks Breakdown:

#### Task 7.1: Database Foundation for Disciplinary Actions
* **Scope:** Migration & Eloquent model (`DisciplinaryAction.php`).
* **Fields:**
  - `user_id` (foreignUuid cascade)
  - `academic_detail_id` (foreignId cascade)
  - `sanction_type` enum (`course_cancellation`, `repeat_session`, `suspension`, `rustication`, `expulsion`)
  - `course_id` (nullable context reference from the initial foundation; Task 7.2 targets an exact result attempt through `result_id` instead)
  - `academic_session` (e.g., '2024/2025')
  - `semester` (nullable, 'first' or 'second')
  - `senate_ref_no` (use an institutionally approved format accepted by the shared Senate-reference validator, e.g., 'SEN-2026-042')
  - `verdict_date` (date)
  - `effective_session` (string)
  - `resumption_session` (nullable string, for suspensions and rustication)
  - `is_active` (boolean default true)
  - `is_appealed` (boolean default false)
  - `appeal_status` (nullable string: 'pending', 'upheld', 'quashed')
  - `sanctioned_by` (foreignUuid nullable -> users)
  - `student_status_record_id` (nullable foreign key linking suspension/expulsion sanctions to their authoritative Phase 6.7 status event)
  - `remarks` (text nullable)
* **Relationships:** Wire on `User` (`disciplinaryActions`) and `AcademicDetail`.
* **Constraints:** Define `is_active` semantics per sanction type; it must not become a competing suspension/expulsion status source. Align Senate-reference validation with institutional policy and the existing `StudentStatusService` validator.
* **Scope decision:** Phase 7 is UG-only for its initial implementation, consistent with this roadmap and the project-wide UG/PG isolation rule. Task 7.1 adds a neutral, additive record foundation only; it does not add enforcement behavior or change PG workflows, including PG payments. Any expansion to PG requires separate approval and impact review.
* **Automated Test:** `tests/Unit/DisciplinaryActionFoundationTest.php`
* **Status:** Implemented; migration, model relationships, and foundation tests are in place.

#### Task 7.2: Core Disciplinary Enforcement Service (`DisciplinaryActionService`)
* **Scope:** Backend orchestration service applying Senate sanctions.
* **Tasks:**
  - `applySanction(array $data)`: Enforces database changes based on `sanction_type`:
    - Add a nullable `result_id` reference for course cancellations; target one released attempt and use its registered-course/result snapshots as the historical course reference.
    - If `course_cancellation`: record the original values in immutable audit metadata, set the sanctioned grade outcome with remark `MALPRACTICE (SENATE REF)`, recalculate existing GPA records, and dispatch the resulting mandatory carry-over. Never delete the original attempt.
    - If `repeat_session`: apply the `STANDING_REPEAT` outcome through `AcademicProgressionService`, annotate affected approved attempts with `REPEAT SESSION (SDC: SENATE REF)`, and retain enough before-state to reverse the progression and remarks if quashed.
    - If `suspension` or `rustication`: require effective and end calendar dates in addition to sessions, create a time-bounded `DISCIPLINARY` suspended status event through `StudentStatusService`, and retain its returned `student_status_record_id`.
    - If `expulsion`: create the permanent `DISCIPLINARY` status event through `StudentStatusService`; enforce restrictions through shared gates while retaining authorized historical-record access.
  - `liftSanction(int $actionId, string $resolutionRef)`: Record and audit the Senate appeal outcome, then reverse each sanction's effects. Restore original result/progression values where an appeal quashes the sanction, without deleting the sanction or decision history.
  - Hook into `GraduationService`: Blocks eligibility based on active, effective disciplinary sanctions and authoritative student status, without duplicating status rules.
  - Enforce the department-scoped `disciplinary_actions.manage` capability (with administrator override) and immutable audit records for sanction application, appeal, and reversal.
* **Automated Test:** `tests/Unit/DisciplinaryActionServiceTest.php`
* **Status:** Implemented; reversible service effects, UG-only capability enforcement, immutable audit entries, and graduation integration are in place.

#### Task 7.3: Exam Officer Disciplinary Management UI
* **Scope:** Livewire component under `app/Http/Livewire/ExamOfficer/ManageDisciplinaryActions.php` and view.
* **Tasks:**
  - Student search by Matriculation Number or Name.
  - Modal form to apply a Senate-approved sanction (Type, Course, Session, Senate Reference No, Reason, effective/resumption period where applicable).
  - Data table showing Active vs Historical/Lifted sanctions, linked institutional status, appeal state, and effective period.
  - Authorized actions to record appeals or Senate reversals with required resolution reference and audit details.
  - Permission-aware actions backed by server-side authorization; UI visibility alone is not authorization.
  - Route: `/exam-officer/disciplinary-actions` & sidebar menu item.
  - Validates session source from authoritative `registered_courses.academic_session`, normalized matric-number search, proper ID typing, and `View detail` modal behavior.
  - Includes eager loading for `academicDetail` to avoid strict lazy-loading exceptions in the table render path.
* **Automated Test:** `tests/Feature/ExamOfficerDisciplinaryManagementTest.php`
* **Status:** Completed and verified with `php artisan test --filter=ExamOfficerDisciplinaryManagementTest --compact` (8 tests passed, 18 assertions).

#### Task 7.4: Broadsheet & Official Transcript Integration
* **Scope:** Display and audit integration.
* **Tasks:**
  - `ResultReportingService`: Departmental & Senate broadsheets display remarks `REPEAT SESSION (SDC)` or `WITHHELD (MALPRACTICE)` with the Senate reference where appropriate.
  - `TranscriptService`: Preserves original attempts and historical accuracy, uses standard NUC `[R]` markers where applicable, and includes Senate disciplinary remarks where legally mandated.
  - Verify that a quashed sanction removes its active reporting/enforcement effect while preserving the original sanction and appeal history.
* **Status:** Implemented and verified. Active sanctions now appear in the official broadsheet and transcript payloads; a focused regression suite confirms the display and enforcement behavior remain correct.
* **Verification:** `php artisan test --filter=DisciplinaryActionServiceTest --compact` (10 tests passed, 40 assertions).

---

## Phase 8: Senate Grade Correction System (🚧 IMPLEMENTATION IN PROGRESS)

* **Goal:** Let explicitly authorized staff apply a verified Senate decision to one released result or a precisely filtered cohort, with immutable per-result audit and consistent academic recalculation.
* **Risk Profile:** High. A correction changes an official grade and may affect GPA/CGPA, carry-over status, progression, transcripts, and graduation eligibility.
* **Status:** Initial UG implementation underway; audit migration is applied in the current environment. Reversal workflow and full consumer verification remain outstanding.
* **Scope:** UG result corrections only for the initial release. PG results remain unchanged unless separately specified and reviewed.

### Governance and Workflow

The ordinary result workflow remains unchanged:

```text
Lecturer → Coordinator → Exam Officer → Released
```

A Senate correction is an exceptional action on an already released result:

```text
Official Senate decision and evidence
  → Verification against the authoritative decision/minutes
  → Staff member with the dedicated capability searches for one student and one released course attempt
  → Preview original marks, proposed adjustment, revised grade, and academic impact
  → Confirm and apply this one correction
  → Audit record and consistent GPA/progression recalculation
```

Corrections may target one student/result or a narrowly defined cohort. Bulk application is permitted only after selecting course of study/department, historical result level, exact course offering, academic session, semester, and target group (all released results or failed results only). The preview lists each student's current and revised total/grade, flags totals above 100, and requires confirmation naming the cohort and count. Apply atomically, with one immutable audit row per result under the same verified Senate reference. Enforce capability scope on every student, block already-corrected or unsafe carry-over cases, cap one operation at 250 results, and require a fresh preview if the cohort changes. Do not provide unfiltered or background mass correction. Never interpret “across the course” as every session or every course sharing a similar code.

### Supported Correction Semantics

- The default operation is a **mark adjustment** to the released result. Example: original total `48`, Senate-authorized adjustment `+2`, corrected total `50`; calculate the resulting letter grade and grade point using the existing `GradeCalculationService` and the institution's configured grading scale. Under the current service, `50` maps to grade `C` and 3 grade points.
- Preserve the original CA, exam, total, grade, and grade point in the immutable correction audit record. Store the adjustment explicitly and make the corrected total/grade the effective official result used by existing application calculations and reports.
- Do not silently allocate a total-mark adjustment to CA or examination marks. Keep the original CA/exam breakdown and display the Senate adjustment separately. If the Senate decision explicitly changes CA or exam marks, record the authorized component change and derive the corrected total from those components.
- Validate corrected values against the applicable course assessment limits and total-score bounds. Reject an adjustment that conflicts with the verified decision or course configuration; do not impose an arbitrary percentage cap that could reject a legitimate Senate ruling.
- Do not permit a grade-only/status-only override that conflicts with the corrected score and configured grading scale. Any different institutional policy requires explicit approval and its own specification.

### Senate Decision Verification and Authorization

- Require the Senate reference, decision date, minutes/decision reference, detailed reason, and evidence location or attachment where institutional policy allows it.
- A reference matching a string pattern is **not proof** of Senate authorization. Record how the decision was verified against an authoritative Senate decision register, minutes, or approved evidence, including verifier and verification time where the process supports it. Only verified decisions may be implemented.
- Require the dedicated `senate_grade_correction` capability regardless of the staff member's account role. The capability is inactive by default, can be assigned to staff roles (never students/applicants), and is granted/revoked through the existing capability-management workflow. Department scope limits which results they can correct.
- Enforce authorization and workflow checks in the backend service and route/component; hiding the menu item is not security.
- Require a final confirmation that names the student, course, session/semester, original mark, adjustment, revised mark/grade, and Senate reference.

### Audit Data and Idempotency

Create an immutable `senate_grade_corrections` record for each corrected result. At minimum, record:

- `result_id` (the authoritative result-attempt link; avoid redundant student/course foreign keys unless a concrete reporting requirement needs them)
- Senate reference, decision date, minutes/decision reference, and verified evidence metadata
- Correction method (`total_mark_adjustment` or explicitly authorized component correction), adjustment amount, and reason
- Before and after CA/exam/total/grade/grade-point values as applicable
- Implementing staff user, decision verifier where applicable, implementation timestamp, and optional implementation notes
- Reversal/supersession linkage if a later appeal or Senate decision reverses the correction

Preserve the original result values in the audit history. The result row holds the **current effective** marks and grade so existing SQL-based consumers remain correct; do not rely only on Eloquent accessors that queries, aggregates, and exports may bypass. Never delete or rewrite correction audit entries. A reversal is another audited action that restores the authorized prior effective values.

Enforce idempotency in the database and service: the same Senate reference must not be applied twice to the same result. Multiple results may share one Senate reference, and a later distinct Senate decision may create a new correction for that result.

### Atomic Application and Academic Recalculation

The service must apply one correction inside a database transaction:

1. Lock and reload the target result; verify it is released, belongs to the selected student/course/session, and has not already been corrected by this Senate reference.
2. Recheck user capability, decision verification, mark bounds, and the expected current result values.
3. Persist the immutable before/after audit entry and update the result's effective score, grade, grade point, and quality points consistently.
4. Recalculate the affected session/semester GPA and cumulative GPA using existing result and registered-course snapshot rules.
5. Reconcile carry-over state if the corrected grade changes pass/fail, and recompute relevant progression recommendations without creating an institutional withdrawal decision. Senate status decisions continue to use `StudentStatusService`.
6. Commit only when all required database changes succeed. Make retries safe; inspect/handle any external side effects through an idempotent mechanism rather than assuming a failed request rolled back earlier writes.

### UI and Reporting

The Senate Grade Correction interface provides separate individual and bulk pages. Individual correction searches by student and released result. Bulk correction filters by course of study/department, historical result level, exact course offering, session, semester, and target group. Department filter options stay within the user's granted scope. Department scope is based on the student's course-of-study department, so shared service-course results (for example, a Microbiology student's GST course) are included even when another department owns the offering. Course choices come from released results accessible to the user. Show the cohort's before/after scores and grades before applying, and provide an audit history for individual results.

After correction, broadsheets, transcripts, student results, result review panels, GPA calculations, carry-over processing, and progression reports must all read the same effective result values. Show correction annotations and audit details in staff-facing reports and review tools only; student result pages and printed statements must show the corrected effective result without revealing that a Senate correction occurred. Add a correction ledger searchable by Senate reference, session, department/course, student, and implementing staff user. Reports should include original values, adjustment, corrected values, reason/reference, verifier, implementer, and timestamps.

Keep the interface aligned with the existing Soft UI design system, accessible, responsive, and explicit about provisional previews versus applied corrections. Bulk correction must be limited to an explicitly filtered cohort and use a before/after preview with atomic application.

### Tasks Breakdown

#### Task 8.1: Governance and Data Foundation
- [x] Reuse the existing Senate reference validator; require an evidence attachment and officer attestation of verification against official minutes/register (institutional policy confirmation is still required).
- [x] Create the immutable correction audit migration/model and `Result` relationship; enforce per-reference/per-result idempotency.
- [x] Add single-result validation and dedicated capability management integration.
- Add unit tests for allowed adjustment/component cases, mark bounds, and duplicate prevention.

#### Task 8.2: Transactional Service
- [x] Implement transactional apply for one correction at a time.
- [x] Lock and revalidate the released result; record original/effective values; update the result and recalculate GPA/CGPA, carry-over state, and applicable progression recommendations atomically.
- [ ] Implement audited reversal/supersession; do not edit or delete an applied audit row.
- Add service tests for transaction rollback, retry safety, pass/fail transitions, and lazy-loading-disabled execution.

#### Task 8.3: Exam Officer Interface
- [x] Add capability-protected single-result search, preview, confirmation, apply, and history views.
- Capture Senate reference/date/minutes/evidence, verification details, reason, and the explicitly authorized adjustment.
- Implement filtered cohort correction with preview, confirmation, and per-result audit entries.
- Add authorization, validation, and accessible UI feature coverage.

#### Task 8.4: Effective Result Integration
- Update all SQL and Eloquent consumers to use the result row's effective marks/grade consistently.
- [x] Annotate corrected grades in staff-facing Senate broadsheets; student result/statement displays show only effective values without a Senate-correction annotation.
- [ ] Verify and annotate every transcript and staff review consumer.
- Verify GPA/CGPA, carry-over, progression, and graduation-facing calculations after a corrected result.
- Add integration tests for each affected consumer and reversal behavior.

#### Task 8.5: Audit Reporting
- [x] Build a correction ledger and per-result history with original values, adjustment, corrected values, evidence/verifier, reason, implementer, and timestamps.
- [x] Complete ledger filtering by session, department/course, student, reference, and implementing officer.
- Add report authorization and coverage for filters, history, and reversals.

#### Task 8.6: Capability Management
- Add `senate_grade_correction` to existing capability management with a clear description and inactive default.
- Test grant/revoke audit behavior and backend denial when the dedicated capability is absent or outside its department scope, regardless of account role.

### Implementation Guidelines

1. Apply one released result or a filtered cohort of up to 250 results per operation.
2. Verify the Senate decision; a formatted reference alone is insufficient.
3. Preserve original values in immutable audit history and use the result row for current effective values.
4. Update result, GPA, carry-over, and progression data consistently and idempotently.
5. Keep standard result approval and Senate-approved institutional status workflows intact.
6. Keep the 250-result transaction limit; do not add unfiltered/background bulk processing or unapproved PG behavior.

---
## Phase 9: TALL Stack Performance Optimisation (✅ COMPLETED)
* **Goal:** Eliminate N+1 query patterns, redundant full-table loads, and missing DB indexes across all Livewire components in the system.
* **Risk Profile:** Zero (no schema changes beyond index additions; no business logic altered).
* **Status:** **Quick Wins and Tasks 9.1–9.7 Completed (Phase 9 Complete)**

> 📌 **SCOPE:** This phase targets only the Livewire backend components and blade views. No result calculations, grading logic, or progression rules are modified.

### Quick Wins Checklist (✅ COMPLETED — September 2026)

- [x] **`ManageUserCapabilities` — 4 COUNT → 1 `selectRaw` aggregate**
  - Replaced 4 separate `UserCapability::count()` calls with a single `selectRaw(...)` — saves 3 DB round-trips on every render.
- [x] **`ManageUserCapabilities` — `staffList` guarded behind `$showAssignModal`**
  - Staff query (50-user scan) now only runs when the assign modal is open.
- [x] **`manage-user-capabilities.blade.php` — filter `wire:model` → `wire:model.live`**
  - `filterCapability`, `filterDepartment`, `filterStatus` now respond immediately on change.
  - `searchQuery` debounce raised from `300ms` → `500ms`.
- [x] **`exam-officer-result-review.blade.php` — filter selects `wire:model` → `wire:model.live`**
  - `selectedDepartmentId`, `selectedSession`, `selectedSemester`, `statusFilter` now trigger immediately.
- [x] **`CourseAllocationManager::mount()` — `->distinct()` on session plucks**
  - `RegisteredCourse` and `CourseAllocation` plucks now use `SELECT DISTINCT` at SQL level.
- [x] **`CoordinatorManager::mount()` — `->distinct()` on session plucks**
  - `RegisteredCourse`, `Coordinator`, and `AcademicDetail` plucks now use `SELECT DISTINCT`.
- [x] **DB Performance Indexes migrated** (`2026_09_15_105618_add_performance_indexes_to_key_tables.php`)
  - `idx_ucap_capability_active` on `user_capabilities(capability, is_active)`
  - `idx_results_dept_session_semester_status` on `results(department_course_id, academic_session, semester, status)`
  - `idx_coordinators_cohort_lookup` on `coordinators(course_id, student_level_id, academic_session)`
  - `idx_adetails_session_course_level` on `academic_details(admission_session, course_id, student_level_id)`

---

### Remaining Tasks (Medium / High Impact)

#### Task 9.1: Fix N+1 Student Count Loop in `CoordinatorManager` (✅ COMPLETED)
* **File:** `app/Http/Livewire/Admin/CoordinatorManager.php`
* **Problem:** `render()` fires one `AcademicDetail::count()` query per coordinator row on each page (up to 15 queries per Livewire update).
* **Fix:** Replaced the per-row loop with two grouped SQL aggregate queries keyed by coordinator ID.
* **Tasks:**
  - [x] Replace the student count loop with a single grouped `selectRaw` query pattern
  - [x] Pass results as a keyed collection to the view
* **Verification:** `php artisan test --filter=CoordinatorManagerPerformanceTest --compact` (1 test passed, 2 assertions).

#### Task 9.2: Cache Lookup Tables in `CoordinatorManager` (✅ COMPLETED)
* **File:** `app/Http/Livewire/Admin/CoordinatorManager.php`
* **Problem:** `render()` always calls `Department::orderBy('name')->get()`, `Course::with('department')->orderBy('name')->get()`, and `StudentLevel::all()` — three full-table loads on every Livewire interaction.
* **Fix:** Moved these into `mount()` as public component properties so they are loaded once per component lifecycle.
* **Tasks:**
  - [x] Add cached public properties for departments, courses, and student levels
  - [x] Populate them in `mount()` instead of `render()`
  - [x] Remove the three queries from `render()`
* **Verification:** `php artisan test --filter=CoordinatorManagerPerformanceTest --compact` (1 test passed, 2 assertions).

#### Task 9.3: Fix `CoordinatorResultReview::loadCourseSummaries()` — PHP-side Aggregation (✅ COMPLETED)
* **File:** `app/Http/Livewire/Coordinator/CoordinatorResultReview.php`
* **Problem:** `loadLegacyCourseSummaries()` pulls **all** `Result` rows for the department and session into a PHP collection, then groups/counts them in PHP. For large departments this transfers MB of data.
* **Fix:** Replaced the legacy PHP grouping with a single SQL aggregate query and retained the existing `$courseSummaries` structure for the view.
* **Tasks:**
  - [x] Rewrite `loadLegacyCourseSummaries()` to use grouped SQL aggregation instead of `Result::get()` + PHP collection grouping
  - [x] Preserve the `$courseSummaries` array structure passed to the view
  - [x] Run `tests/Feature/ResultApprovalWorkflowTest.php` to confirm no regression
* **Verification:** `php artisan test --filter=ResultApprovalWorkflowTest --compact` (passed with all workflow scenarios green)

#### Additional Governance Queue Task & UX Restructuring: `StudentStatusManagement` Performance & Workflow Tabs (✅ COMPLETED)
* **File:** `app/Http/Livewire/Student/StudentStatusManagement.php` & `resources/views/livewire/student/student-status-management.blade.php`
* **Problem:** 
  1. The student-status dashboard had no surface view for recommended status records awaiting Senate submission, and candidate evaluation for withdrawal reviews fetched all users in memory, causing ~4s request latency per Livewire update.
  2. `student-status.record-senate-approved-withdrawal` gate was missing from `AuthServiceProvider.php` gate mappings, causing 403 authorization errors when attempting to record Senate-approved withdrawals.
  3. `scopedWorkflowRecords` and `render()` queried only `ACADEMIC_WITHDRAWAL`, omitting specific enum values (`ACADEMIC_WITHDRAWAL_PROGRAM`, `ACADEMIC_WITHDRAWAL_UNIVERSITY`, `VOLUNTARY_WITHDRAWAL`, `MEDICAL_WITHDRAWAL`).
* **Fix:**
  - Added 4 top-level metric summary cards (Due for Review, Recommendations, Pending Senate, Reinstatements) and a 5-tab pill navigation bar (`overview`, `review`, `recommendations`, `senate`, `reinstatement`).
  - Added dedicated **"Recommendations Pending Senate Submission"** tab with direct inline "Submit to Senate" actions for records in `WORKFLOW_RECOMMENDED` state.
  - Scoped `dueForWithdrawalReviewList()` candidates at SQL level (`whereHas('academicProgressionRecords', ...)`), capped evaluation at 50 candidates, and eager-loaded `studentStatusRecords`.
  - Cached `$sessions` and `$departments` dropdown lists using `Cache::remember`.
  - Registered missing gate mapping in `AuthServiceProvider.php`: `'student-status.record-senate-approved-withdrawal' => 'recordSenateApprovedWithdrawal'`.
* **Tasks:**
  - [x] Add a `dueForWithdrawalReviewList()` method with DB-level candidate scoping and batch limits for high-performance evaluation
  - [x] Add `$pendingSubmissions` query and tab for `WORKFLOW_RECOMMENDED` state records
  - [x] Implement 5 top-level visual workflow tabs and metric summary bar in Blade layout
  - [x] Register missing gate mapping in `AuthServiceProvider.php`
  - [x] Add feature coverage for the queue and tabs in `tests/Feature/StudentStatusManagementUiTest.php` and policy tests
* **Verification:** `php artisan test --filter=StudentStatus` (55 tests passed, 155 assertions).

#### Task 9.4: Fix `ResultEntry::loadStudentsAndResults()` — PHP-side Sort (✅ COMPLETED)
* **File:** `app/Http/Livewire/Lecturer/ResultEntry.php`
* **Problem:** `RegisteredCourse::with(['academicDetail.user'])->get()->sortBy(...)` pulls all students into PHP memory and sorts there instead of at the DB level.
* **Fix:** Add a `join` on `academic_details` and use `->orderBy('academic_details.matric_no')` before `->get()`.
* **Tasks:**
  - [x] Rewrite the `RegisteredCourse` query in `loadStudentsAndResults()` to use `->join('academic_details', ...)->orderBy('academic_details.matric_no')->select('registered_courses.*')->get()`
  - [x] Remove the `->sortBy()` and `->values()` PHP-side sort calls
  - [x] Add regression coverage in `tests/Feature/LecturerDashboardAllocationSessionTest.php` for matric-number ordering.
* **Verification:** `php artisan test tests/Feature/LecturerDashboardAllocationSessionTest.php --compact` (3 tests passed).
* **Agent Prompt:**
  > *"In `app/Http/Livewire/Lecturer/ResultEntry.php`, in `loadStudentsAndResults()`, replace the `->get()->sortBy(fn($rc) => $rc->academicDetail->matric_no)` pattern with a SQL-level `->join('academic_details', 'academic_details.id', '=', 'registered_courses.academic_detail_id')->orderBy('academic_details.matric_no')->select('registered_courses.*')->get()`. Keep the existing `->with(['academicDetail.user'])` eager load."*

#### Task 9.5: Fix `ResultEntry::hydrate()` — Redundant Relation Reloads (✅ COMPLETED)
* **File:** `app/Http/Livewire/Lecturer/ResultEntry.php`
* **Problem:** `hydrate()` fires on every Livewire request and calls `loadMissing()` unconditionally, re-querying the DB for relations that are already loaded.
* **Fix:** Store the IDs, not the full model, in Livewire state. Load relations once in `render()` using `->loadMissing()` only when needed.
* **Tasks:**
  - [x] Store only `$allocationId` (not `$allocation` model) in Livewire state
  - [x] Fetch `$allocation` fresh in `render()` with `->with(['departmentCourse.studentCourse'])`
  - [x] Remove the `hydrate()` method entirely
* **Verification:** `php artisan test tests/Feature/LecturerDashboardAllocationSessionTest.php --compact` (4 tests passed, 23 assertions).
* **Agent Prompt:**
  > *"In `app/Http/Livewire/Lecturer/ResultEntry.php`, remove the `hydrate()` method. Instead, in `mount()` store only `$this->allocationId`. In `render()`, fetch `$allocation = CourseAllocation::with(['departmentCourse.studentCourse'])->find($this->allocationId)` once and pass it to the view. Update all references to `$this->allocation` in action methods to re-fetch via `CourseAllocation::find($this->allocationId)` when needed."*

#### Task 9.6: Fix `ResultEntry` — Lazy Loading Exception on `$students` (✅ COMPLETED)
* **File:** `app/Http/Livewire/Lecturer/ResultEntry.php`
* **Problem:** `$students` was a `public` Livewire property holding an Eloquent Collection. On every subsequent Livewire request, Livewire serialised the collection but stripped all eager-loaded relations. Accessing `$student->academicDetail` in the Blade view (or in `loadStudentsAndResults()`) then triggered the `LazyLoadingException` because lazy loading is disabled project-wide.
* **Fix:** Remove `public $students` from component state. Add a `#[Computed]` `students()` method and a `protected fetchStudents()` helper that always re-fetches with `->with(['academicDetail.user'])`. Pass the freshly fetched collection from `render()` into the view; `downloadTemplate()` also calls `fetchStudents()` directly.
* **Tasks:**
  - [x] Remove `public $students = []` from Livewire state
  - [x] Add `#[Computed] public function students()` that delegates to `fetchStudents()`
  - [x] Add `protected fetchStudents(?CourseAllocation)` that queries with eager loads
  - [x] Pass `$students` from `render()` into the view
  - [x] Update `downloadTemplate()` to call `fetchStudents()` instead of `$this->students`
* **Verification:** `php artisan test tests/Feature/LecturerDashboardAllocationSessionTest.php --compact` (4 tests passed, 27 assertions — including the `preventLazyLoading(true)` scenario).

#### Task 9.7: Broadsheet Academic Standing, Probation, and Two-Tier Withdrawal (W/U & W/P) Engine (✅ COMPLETED)
* **Goal:** Align Departmental and Senate Broadsheets (`SenateBroadsheetController`, `ResultReportingService`, `senate-broadsheet.blade.php`, and `AcademicProgressionService`) with the official Waziri Umaru Federal Polytechnic / Federal University Birnin Kebbi (FUBK) Senate Grade Report layout and regulations.
* **Scope:**
  - **Standing Calculation on Unreleased Broadsheets:** Support passing computed provisional CGPA to `AcademicProgressionService::determineAcademicStanding(User $user, ?float $calculatedCgpa = null)` so provisional staff broadsheets without persisted `ResultGpaRecord` rows evaluate standing dynamically instead of defaulting to `PROMOTED`.
  - **FUBK Affiliation Regulations:**
    - `CGPA 4.50 – 5.00`: Good Standing / First Class Honours
    - `CGPA 3.50 – 4.49`: Good Standing / Second Class Upper Division (2:1)
    - `CGPA 2.50 – 3.49`: Good Standing / Second Class Lower Division (2:2)
    - `CGPA 1.00 – 2.49`: Good Standing / Third Class Honours
    - `CGPA 0.75 – 0.99`: `STATUS: ON PROBATION`, listing uncleared courses under `REPEAT: [courses]`.
    - `CGPA 0.50 – 0.74`: `STATUS: WITHDRAWN FROM PROGRAM` (W/P), listing uncleared courses under `REPEAT: [courses]`.
    - `CGPA 0.00 – 0.49`: `STATUS: WITHDRAWN FROM THE UNIVERSITY` (W/U), listing uncleared courses under `REPEAT: [courses]`.
    - `Two consecutive academic semesters on probation`: recommend W/P for Senate review, even if a later CGPA improves; do not present this as an official withdrawn status.
    - `CGPA ≥ 1.00`: `PASS` when all courses cleared; `REPEAT: [courses]` when deficiencies exist (no `STATUS:` line).
  - **Senate Broadsheet Summary Footer:**
    - Correctly tally `PASS`, `PROBATION`, `WITHDRAWN` (combining W/U and W/P), `SPECIAL CASES` (0 examination units / unexamined / DE), and `OTHERS` (students with CGPA ≥ 1.00 having repeat courses).
* **Tasks:**
  - [x] Extend `AcademicProgressionService::determineAcademicStanding()` to accept `?float $calculatedCgpa = null`, check consecutive probation semesters (threshold = 2 semesters), and return academic withdrawal recommendation standings without changing official status.
  - [x] Update `AcademicProgressionService::getNextEligibleLevel()` to retain current level on withdrawal standings.
  - [x] In `ResultReportingService::getDepartmentalBroadsheet()`, pass computed CGPA to standing determination and assign FUBK-compliant `$statusText` and `$remark`.
  - [x] In `ResultReportingService::getSenateSummaryStats()`, correctly categorize withdrawn, probation, special cases, and repeat students.
  - [x] Update `resources/views/reports/senate-broadsheet.blade.php` to display `REPEAT:` courses and `STATUS:` lines matching official FUBK Print SR4 specifications.
* **Verification:** Unit and feature test suites covering progression, withdrawal, and broadsheet rendering.

---

## How to Manage Cache and Migrations on Production

Instruct your agent to use this script template whenever executing updates:

```bash
# Put app in maintenance mode during updates
php artisan down

# Execute migrations safely
php artisan migrate --force

# Reset cache configs
php artisan cache:clear
php artisan config:clear
php artisan view:clear
php artisan route:clear

# Warm cache config back up
php artisan config:cache
php artisan route:cache

# Return online
php artisan up
```
