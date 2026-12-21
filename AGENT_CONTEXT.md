# AGENT_CONTEXT - Admission Management & Student MIS System

## Documentation Metadata

**Last Audited:** October 2026
**Project Version:** 1.0.0  
**Documentation Version:** 1.0  
**Maintained By:** Project team
**Status:** Production system with active maintenance; current result-processing status is tracked in `result_processing_agent_phases.md`.

---

## Project Overview

### Product
A Laravel-based Admission Management and Student Management Information System (MIS) for Nigerian academic institutions. Manages complete student lifecycle from admission to graduation with NUC-compliant result processing.

### Main Users
- Applicants (prospective students)
- Students (enrolled students)
- Admin (system administrators)
- HOD (Heads of Department)
- Lecturers (faculty members)
- Exam Officers (result approvers)
- CIT (technical support)
- Coordinators (programme coordinators)
- IdCard Officers (ID card management)

### Main Workflow
1. User registration (applicant/student/admin)
2. Application submission with document uploads
3. Application review and approval
4. Fee payment processing
5. Course registration
6. Result processing (Phases 1-5 implemented; snapshot regression test execution and the carry-over retake GPA policy remain pending; see `result_processing_agent_phases.md`)
   - Result workflow notifications are implemented for submissions, resubmissions, returns, and handoffs. The notification migration and scheduled `notifications` queue worker must be present in the target deployment.
7. Graduation processing (Phase 6 completed; details are tracked in `result_processing_agent_phases.md`)
8. Examination Malpractice & Senate Disciplinary Enforcement Engine (Phase 7 completed and verified in production-safe UG scope, including the Exam Officer management UI and service enforcement logic — see [`result_processing_agent_phases.md`](file:///c:/laragon/www/admission/result_processing_agent_phases.md))
9. Senate Grade Correction System (Phase 8 implementation in progress; individual UG corrections require `senate_grade_correction`; bulk cohort corrections require the separate `senate_bulk_grade_correction` capability, department scope, Senate reference/evidence verification, and per-result audit. Students and applicants cannot receive either capability. Student results show effective values without exposing Senate correction details; reversal and complete consumer verification remain — see [`result_processing_agent_phases.md`](file:///c:/laragon/www/admission/result_processing_agent_phases.md))
10. TALL Stack Performance Optimisation (Phase 9 completed: quick wins and Tasks 9.1–9.7 are complete — see [`result_processing_agent_phases.md`](file:///c:/laragon/www/admission/result_processing_agent_phases.md))
11. Coordinator Course Registration Approval: Coordinators review submitted registrations from `generate-student-pin` and can approve/lock them, or return them for changes with a required reason. Returned registrations become editable; students see the Coordinator's reason and can resubmit. Coordinator authorization is checked server-side. Unlock remains available for approved registrations that need later changes.
12. Coordinator Department Course Assignment: `/coordinator/add-course` assigns canonical `student_courses` records to a department. The catalog and assigned-course lists are separately paginated; catalog search is debounced and matches course code/title; level and semester labels come from saved course data. Use semantic buttons, visible loading/empty states, and department-scoped edit/delete operations. Do not poll the page for updates; Livewire actions refresh the affected lists.
13. Coordinator result review scopes results to the students' department, assigned Coordinator IDs, and cohort. It must include shared service courses even when the `department_courses` offering belongs to another department.

### What Makes This Different
- NUC-compliant grading system for Nigerian universities
- Course versioning for historical data integrity
- Automatic carry-over course registration
- Department-level unit validation
- Comprehensive role-based access control
- Production-safe deployment strategies (no Git/staging)

---

## Technology Stack

### Backend
- **Framework:** Laravel 12.x
- **PHP:** ^8.3
- **Database:** MySQL
- **Authentication:** Laravel Sanctum 4.0
- **Queue:** Laravel Queue
- **Scheduler:** Laravel Task Scheduler

### Frontend
- **Framework:** Livewire 3.4
- **Styling:** Tailwind CSS
- **UI Components:** Custom Livewire components

### Key Packages
- barryvdh/laravel-dompdf (PDF generation)
- maatwebsite/excel (Excel export)
- simplesoftwareio/simple-qrcode (QR codes)
- laravel/pulse (monitoring)
- mailersend/laravel-driver (email)

---

## Repository Structure

```
app/
├── Console/Kernel.php              # Scheduled tasks
├── Enums/                         # Role and status enums
│   ├── Role.php
│   ├── ApplicationStatus.php
│   ├── ProgrammesEnum.php
│   ├── StudentLevel.php
│   └── TransactionStatus.php
├── Http/
│   ├── Controllers/               # HTTP controllers
│   ├── Livewire/                 # Livewire components
│   ├── Middleware/               # Authentication & authorization
│   └── Kernel.php
├── Models/                        # Eloquent models
│   ├── User.php
│   ├── UserCapability.php
│   ├── Programme.php
│   ├── Department.php
│   ├── Course.php
│   ├── CourseVersion.php
│   ├── CourseChangeHistory.php
│   ├── CourseMapping.php
│   ├── DepartmentCourse.php
│   ├── RegisteredCourse.php
│   ├── Result.php
│   ├── ResultGpaRecord.php
│   ├── ResultApproval.php
│   ├── CarryOverCourse.php
│   ├── AcademicDetail.php
│   └── Transaction.php
├── Policies/                      # Authorization policies
│   ├── UserPolicy.php
│   ├── RolePolicy.php
│   ├── CategoryPolicy.php
│   └── ItemPolicy.php
├── Services/                      # Business logic & calculations
│   ├── GradeCalculationService.php
│   ├── AcademicProgressionService.php
│   ├── StudentStatusService.php
│   ├── CarryOverRegistrationService.php
│   ├── PaymentService.php
│   ├── CourseRegistrationService.php
│   └── AcademicSessionService.php
└── Providers/                     # Service providers
database/
├── migrations/                    # Database schema definitions
└── seeders/                       # Database seeders
routes/
├── web.php                        # Public and applicant routes
├── admin.php                      # Admin routes
├── student.php                    # Student routes
├── hod.php                        # HOD routes
├── lecturer.php                   # Lecturer routes
└── exam_officer.php               # Exam Officer routes
resources/
├── views/                         # Blade templates
└── livewire/                      # Livewire component views
```

---

## User Roles & Privileges

### Role: Admin
**Can:**
- Full system access
- User management (create, edit, delete)
- Role management
- Department and programme management
- Course management
- Fee structure configuration
- System configuration

**Cannot:**
- None (full access)

**Accessible Modules:**
- All modules

### Role: Applicant
**Can:**
- Register account
- Submit application
- Upload documents (O-level results, certificates)
- Make payments
- View application status
- Update profile

**Cannot:**
- Access other users' data
- Modify system configuration
- Approve applications

**Accessible Modules:**
- Application portal
- Payment portal
- Profile management

### Role: Student
**Can:**
- Register for courses
- View released results and academic standing
- Make fee payments
- View academic details
- Download or preview official transcripts
- Update profile

**Cannot:**
- Modify course data
- Approve results
- Access other students' data

**Accessible Modules:**
- Student portal
- Course registration
- Fee payment
- Result viewing

### Role: HOD (Head of Department)
**Can:**
- Manage department courses
- Approve department applications
- View department student data
- Allocate courses to lecturers

**Cannot:**
- Access other departments' data
- Modify system-wide configuration

**Accessible Modules:**
- HOD portal
- Department management
- Legacy HOD result review (`/hod/results-review`) is deprecated; the UG approval stage is the Coordinator

### Role: Lecturer
**Can:**
- Enter results for assigned courses (CA 0–40, Exam 0–60)
- View allocated courses
- Download CSV template and upload bulk results
- Submit results to the assigned Coordinator for review

**Cannot:**
- Approve results
- Access other lecturers' data
- Modify course structure

**Accessible Modules:**
- Lecturer portal (`/lecturer/dashboard`)
- Result entry (`/lecturer/result-entry/{courseAllocation}`)

### Role: Exam Officer
**Can:**
- Audit and review coordinator-approved results across departments
- Generate and export **Departmental Broadsheets**, **Course Score Sheets**, and **Senate Summary Reports** for Academic Board / Senate approval
- Release official semester results to students (auto-triggering GPA and carry-over updates)
- Return results to Coordinator with feedback remarks
- Generate result and performance statistics

**Cannot:**
- Enter initial scores directly (handled by allocated lecturer)

**Accessible Modules:**
- Exam officer portal (`/exam-officer/dashboard`)
- Result auditing, Senate broadsheets, and release (`/exam-officer/results-review`)

### Role: CIT
**Can:**
- System administration
- Technical support
- User account management
- Recover student/applicant accounts from Admin Settings using the CIT role or an active `cit` capability

**Cannot:**
- Modify academic data
- Access financial data

**Accessible Modules:**
- Admin portal (technical)

### Role: Coordinator
**Can:**
- Review and approve submitted course cohort results
- Export Departmental Score Sheets and cohort result summaries for Departmental Board of Examiners
- Return results to Lecturer with required correction remarks
- Oversee student cohort progress and academic standing
- Generate Student PINs for course registration

**Cannot:**
- Enter initial scores directly (handled by allocated lecturer)
- Release results directly to students without Exam Officer / Senate release

**Accessible Modules:**
- Coordinator portal (`/coordinator/dashboard`)
- Course cohort result review (`/coordinator/result-review`)
- Student PIN generation (`/coordinator/generate-student-pin`)

### Role: IdCard Officer
**Can:**
- Generate ID cards
- Manage ID card requests
- Print ID cards

**Cannot:**
- Access other modules
- Modify student data

**Accessible Modules:**
- ID card management

---

## Authentication & Authorization

### Authentication Flow
```
Login
  ↓
Credentials validated (email/password)
  ↓
User authenticated via Laravel Sanctum
  ↓
Session/token created
  ↓
Frontend stores authentication state
  ↓
Requests include authentication header
  ↓
Middleware verifies user
  ↓
Authorization checks permission via Policies
```

### Authentication Mechanism
- **Method:** Laravel Sanctum (token-based)
- **Session:** Session-based for web
- **Password:** Hashed using Laravel's Hash facade
- **Reset:** Email-based password reset

### Authorization
- **Policies:** UserPolicy, RolePolicy, CategoryPolicy, ItemPolicy
- **Middleware:** Role-based middleware on routes
- **Gates:** Custom gates for specific permissions

---

## Database Architecture

### Important Tables

#### `users`
**Purpose:** User accounts with UUID primary keys

**Important Columns:**
- `id` (UUID, primary key)
- `email` (unique)
- `phone` (unique, nullable)
- `jamb_no` (unique, nullable)
- `role` (enum: applicant, student, graduate, hod, admin)
- `surname`, `firstname`, `m_name`
- `programme_id` (foreign key)
- `password`, `vpassword`
- `picture` (profile image)

**Relationships:**
- hasOne AcademicDetail
- hasMany Transactions
- belongsTo Programme

**Used By:** Authentication, user management

#### `programmes`
**Purpose:** Academic programmes (Undergraduate, Postgraduate, HND, ND, NCE, PD)

**Important Columns:**
- `id`
- `name`
- `code`
- `duration`

**Relationships:**
- hasMany Users
- belongsToMany Departments (via department_programmes)

#### `departments`
**Purpose:** Department management

**Important Columns:**
- `id`
- `name`
- `code`
- `school_id`

**Relationships:**
- belongsTo School
- hasMany Users
- hasMany DepartmentCourses

#### `courses`
**Purpose:** Course catalog

**Important Columns:**
- `id`
- `code`
- `name`
- `units`

**Relationships:**
- hasMany DepartmentCourses

**Course creation rule:** `student_courses` is the shared canonical course catalog. Create a course once, identified primarily by its normalized course code; departments should reference the existing catalog course through `department_courses` rather than create another copy. Reject duplicate codes (case-insensitive and ignoring surrounding whitespace) and duplicate titles in the admin form, show field-level guidance, and retain database unique constraints as the final concurrency safeguard. If concurrent creation reaches a unique constraint, show a clear duplicate-and-reuse message while preserving the entered form values. A course code/title change to an existing catalog course is a course-maintenance/versioning decision, not a reason to create a duplicate.

**Coordinator course assignment rule:** `/coordinator/add-course` adds a canonical course to the authenticated coordinator's department. Search both course code and title with a debounce, paginate available and assigned courses independently, and eager-load the course level for display. Show level, semester, and units before assignment. Edit and delete actions must scope the target `department_courses` row to the coordinator's department; deleting an assignment must leave the shared catalog course intact. Do not use polling for list refreshes.

**Academic level display and mapping:** Use `App\\Services\\AcademicLevelService` as the canonical resolver for every user-facing level label. Call `displayLabel()` with the `StudentLevel` record and its programme ID; use `undergraduateLevelOptions()` only for UG-only selectors. Keep IDs as internal values and display the resolved name. Do not add component/view/report-specific formatters or assume `student_level_id` is the label. UG and PG records can reuse IDs with programme-specific meanings, and the configured database, `App\\Enums\\StudentLevel`, and `StudentLevelSeeder` currently disagree. The admin UG course form reads actual `student_levels` rows labeled 100–500 and validates against those rows. Do not relabel or remap existing IDs until the target database has been audited and every affected reference can be mapped unambiguously. When a historical snapshot needs display formatting, extend or reuse `AcademicLevelService` instead of introducing a competing rule. See [`ACADEMIC_LEVEL_MAPPING_PLAN.md`](ACADEMIC_LEVEL_MAPPING_PLAN.md) for the read-only audit and migration design.

#### `department_courses`
**Purpose:** Course allocation to departments

**Important Columns:**
- `id`
- `department_id`
- `student_course_id`
- `units`

**Relationships:**
- belongsTo Department
- belongsTo Course (via student_course_id)
- hasMany RegisteredCourses

**Important Constraints:**
- Foreign key to departments
- Foreign key to courses

#### `registered_courses`
**Purpose:** Student course registrations

**Important Columns:**
- `id`
- `academic_detail_id`
- `department_course_id` (unique constraint - ISSUE: prevents carry-overs)
- `student_level_id`
- `units` (string - should be integer)
- `academic_session`

**Relationships:**
- belongsTo AcademicDetail
- belongsTo DepartmentCourse
- belongsTo StudentLevel

**Important Constraints:**
- Unique on department_course_id (prevents retakes - needs fixing)

#### `academic_details`
**Purpose:** Student academic information & cohort tracking

**Important Columns:**
- `id`
- `user_id`
- `matric_no` (unique)
- `course_id` (foreign key to courses)
- `programme_id`
- `department_id`
- `student_level_id`
- `acad_session` (e.g. '2024/2025')
- `admission_session` (e.g. '2024/2025' - essential for cohort-specific coordinator mapping)
- `coordinator_id` (nullable legacy coordinator reference)

**Relationships:**
- belongsTo User
- belongsTo Programme
- belongsTo Department
- belongsTo StudentLevel
- belongsTo Course
- belongsTo Coordinator
- hasMany RegisteredCourses

#### `transactions`
**Purpose:** Fee payment transactions

**Important Columns:**
- `id`
- `transaction_id`
- `user_id` (UUID)
- `amount` (string - should be decimal)
- `date` (string - should be date)
- `status`
- `RRR` (unique, nullable)
- `acad_session`

**Relationships:**
- belongsTo User

**Important Constraints:**
- Unique RRR for payment reference

#### `olevels`, `olevel_exams`, `olevel_subject_grades`
**Purpose:** O-level result management

**Important Columns:**
- `user_id` (UUID, no index - needs index)
- Subject grades, exam types

**Relationships:**
- belongsTo User

#### `department_max_units`
**Purpose:** Department-level unit constraints

**Important Columns:**
- `department_id`
- `student_level_id`
- `max_units`

**Needs Extension:**
- Add `min_units` field
- Rename to `department_level_units`

---

## Database Relationship Map

```
users
 ├── hasOne academic_details
 ├── hasMany transactions
 ├── hasMany olevel_subject_grades
 ├── hasMany certificate_uploads
 ├── belongsTo programme
 └── belongsTo department (via academic_details)

programmes
 ├── hasMany users
 └── belongsToMany departments (department_programmes)

departments
 ├── hasMany users (via academic_details)
 ├── hasMany department_courses
 └── belongsToMany programmes (department_programmes)

courses
 └── hasMany department_courses

department_courses
 ├── belongsTo department
 ├── belongsTo course (via student_course_id)
 └── hasMany registered_courses

registered_courses
 ├── belongsTo academic_detail
 ├── belongsTo department_course
 └── belongsTo student_level

academic_details
 ├── belongsTo user
 ├── belongsTo programme
 ├── belongsTo department
 └── belongsTo student_level

transactions
 └── belongsTo user
```

---

## Important Business Rules

### Application Submission Rule
An application cannot be submitted until:
1. Required personal information is completed
2. Required documents are uploaded (O-level results, certificates)
3. Payment has been confirmed
4. Programme and department are selected

### Course Registration Rule
A student cannot register for courses unless:
1. Fee payment is confirmed for the session
2. The selected courses are within the configured department unit limits
3. Each course is offered in the current session and semester

### Fee Payment Rule
Payment is required before:
1. Application submission
2. Course Registration
3. Other academic actions only where the route explicitly requires fee confirmation

### Undergraduate Matriculation / Registration Number Generation Rule
Registration numbers (matric numbers) are generated for fresh students upon successful admission and school fees payment verification.

1. **Format Specification:**
   - Standard 10–11 character structure: `[YearCode: 2 digits][ModeOfEntry: 2 digits][FacultyCode: 2 digits][DeptCode: 1–2 digits][Serial: 3 digits]`
   - **Mode of Entry Codes:**
     - `10` = UTME (100 Level fresher entry)
     - `20` = Direct Entry / DE (200 Level fresher entry)
   - **Faculty Code:** Defaults to `90` (e.g. Science / Technology).
   - **Department Code:** 1 or 2 digits from `departments.code` (e.g., `6` for Microbiology, `5` or `50` for Computer Science).
   - **Serial Number:** Strictly 3 digits with zero-padding (`001`, `002`, ... `010`, `011`, ...). Unpadded numbers like `1` are malformed and forbidden.

2. **Unified Department Cohort Sequence (No Skips):**
   - The 3-digit serial number is a **single continuous cohort sequence across the department** for the intake year.
   - UTME and Direct Entry students share the same sequential serial numbers in admission order.
   - Example (Microbiology, Dept 29, Code 6, 2026/2027 intake):
     - `2610906001` to `2610906007` (UTME students, serials 001–007)
     - `2620906008` (DE student, serial 008)
     - `2620906009` (DE student, serial 009)
     - `2620906010` (DE student, serial 010)
     - `2620906011` (DE student, serial 011)
   - DE students do **not** restart counting from `001`; they continue the department's fresher sequence.

3. **Strict UG / PG & Session Isolation:**
   - Postgraduate (PG) records (e.g. `WUFP/PGD/...`, `programme_id = PG`) must **never** be counted when determining undergraduate fresher serial numbers.
   - Returning students from previous academic sessions (e.g. `24%`, `25%`) must **never** be counted toward the new intake's fresher sequence.
   - Only records with `programme_id = ProgrammesEnum::Undergraduate` and matching the current intake session (`matric_no LIKE '{$yearCode}%'`) may be counted.

4. **Livewire & Model Hydration Safety for DE Detection:**
   - In Livewire actions (e.g. `AddMatricNo`), models are rehydrated without relationships.
   - `User::getIsDeAttribute()` must safely ensure relations (`proposedCourse`, `postUtmeUpload`) are loaded before determining DE status (`jamb_score === null || jamb_score === 0`).
   - Callers must explicitly eager-load or `loadMissing(['proposedCourse.department', 'postUtmeUpload'])` before evaluating entry mode.

5. **Collision Protection:**
   - `generateUgRegistrationNumber()` must verify candidate matric numbers against existing records using an atomic check (`do ... while ($exists)`) to guarantee zero duplicate key constraint violations (`1062 Duplicate entry`).

### Result Approval Rule
Results follow a strict multi-level approval state machine:

| Status | Set By | Meaning |
|---|---|---|
| `pending` | System / Coordinator Return | Lecturer draft — editable |
| `submitted` | Lecturer | Locked, awaiting Course Cohort Coordinator review |
| `exam_officer_approved` | Coordinator | Approved by Coordinator, awaiting Exam Officer release |
| `released` | Exam Officer | Official; visible to students; GPA & carry-overs computed |

1. Lecturer enters CA + Exam scores and clicks **Submit to Coordinator** → `pending` → `submitted` (automatically directed to each student's course cohort coordinator via `courseCohortCoordinator`)
2. Coordinator reviews the score sheet:
   - If correct → clicks **Approve & Forward** → `submitted` → `exam_officer_approved` (records `coordinator_approved_by` and `coordinator_approved_at`)
   - If issues found → clicks **Return to Lecturer**, types detailed reason → `submitted` → `pending` (remarks saved; scores unlocked again so lecturer can correct and resubmit)
3. Exam Officer audits coordinator-approved score sheets:
   - If correct → clicks **Release to Students** → `exam_officer_approved` → `released` (triggers GPA and carry-over processing)
   - If issues found → clicks **Return to Coordinator**, types reason → `exam_officer_approved` → `submitted` (returned to coordinator queue)
4. Academic progression may record standing and withdrawal eligibility as a recommendation. Result release must not apply an institutional withdrawal; Senate approval through the student-status workflow is required first.
5. Admins may record an already-approved Senate withdrawal in one submission on `/student-status-management?sidebar=admin` by entering the real Senate reference and decision date. The service atomically records recommendation, Senate submission, approval, and audit history. This is an administrative entry of an existing Senate decision, not a Senate bypass.

**Result workflow notifications (implemented behavior):** Keep the portal workflow status and in-portal notification as the source of truth; email is a prompt for staff who need to act. Notify the next responsible person when the workflow changes hands, and send the person who submitted or forwarded results a brief confirmation:
- Lecturer submits new results or resubmits after corrections: notify the assigned Coordinator that the results are ready for review.
- Coordinator returns results to the lecturer: notify the lecturer with the return reason and a secure link to correct and resubmit.
- Coordinator approves and forwards results: notify the assigned Exam Officer that the results are ready for review.
- Exam Officer returns results to the coordinator: notify the responsible coordinator with the return reason.
- On successful submit, resubmit, or forward, confirm the action to the staff member who initiated it.

Emails should be concise and contain only course, session, semester, the action required, any relevant return reason, and a secure portal link. Do not include student names, matriculation numbers, marks, or result attachments. Make sending idempotent so retries do not produce duplicate messages, and record delivery success/failure for staff follow-up. Do not make email delivery a prerequisite for a workflow status transition.

**Failure handling:** Result status updates occur before downstream GPA, carry-over, progression, and audit processing completes. A 403/error can therefore leave partial writes. Inspect result status, GPA record, carry-over state, progression recommendation, and release audit before retrying.

---

## Main Workflows

### User Registration Workflow
```
Applicant creates an account (`/sign-up` or `/degree-signup`)
  ↓
Email verification
  ↓
Degree applicant searches for a JAMB record (`/applications/search-utme`)
  ↓
Applicant adds phone number and NIN; matched JAMB details are saved to the profile
  ↓
Complete remaining application profile and documents
```

The JAMB-backed profile form checks phone number and NIN uniqueness and explains when either value is already linked to another account. Unexpected profile-save failures are logged and shown with a retry/support message rather than a generic update error.

### Application Workflow
```
Login as Applicant
  ↓
Select Programme and Department
  ↓
Upload O-level Results
  ↓
Upload Certificates
  ↓
Make Payment
  ↓
Submit Application
  ↓
Application Review (Admin/HOD)
  ↓
Status Update (Shortlisted/Recommended/Pending)
  ↓
Admission Offer (if approved)
```

### Course Registration Workflow
```
Coordinator generates PIN after fee confirmation
  ↓
Student activates PIN and selects courses (within unit limits)
  ↓
Student submits the completed course selection for Coordinator review
  ↓
Registration is locked while review is pending; student may print a provisional review copy
  ↓
Coordinator reviews the submitted course list
  ├── Approve & Lock → Official course form is available to the student
  └── Unlock → Student may edit and submit the registration again
```

Students cannot change a submitted registration while it is awaiting review. The Coordinator queue lists submitted students in oldest-first order with their waiting time. Only a Coordinator-approved registration is official; a provisional print is clearly marked and cannot be used as the official form.
### Result Processing Workflow (IMPLEMENTED)
```
Admin/CIT Allocates Course to Lecturer (CourseAllocationManager)
  ↓
Lecturer Enters Scores — CA (0–40) + Exam (0–60) (ResultEntry)
  ↓
  [Optional: CSV Template Download → Bulk Fill → CSV Import]
  ↓
Lecturer Submits → status = 'submitted' (routed to student's Course Cohort Coordinator)
  ↓
Coordinator Reviews Course Cohort Score Sheet (CoordinatorResultReview)
  ├── Issues Found → Return to Lecturer + Reason → status = 'pending'
  ├── Exam Officer return → visible as “Returned by Exam Officer” so Coordinator can return it to Lecturer
  │     ↓ (Lecturer corrects and resubmits)
  └── Approved → status = 'exam_officer_approved'
        ↓
Exam Officer Audits (ExamOfficerResultReview)
  ├── Issues Found (before or after UG release) → Exam Officer returns to Coordinator + audit comment → status = 'submitted'; released UG results are hidden from students while under review
  └── Release to Students → status = 'released'
        ↓
GPA / CGPA Calculated (GradeCalculationService → result_gpa_records)
        ↓
Carry-Over Courses Processed (CarryOverRegistrationService → carry_over_courses)
        ↓
Academic Standing & Progression Evaluated (AcademicProgressionService)
        ↓
Senate Broadsheet & Transcripts (ResultReportingService / TranscriptService)
```

---

## Undergraduate Grading, Academic Standing & Withdrawal Regulations (FUBK Affiliation Standard)

The university operates under the following mandatory academic standing and degree classification rules:

### 1. Degree Classification & Good Standing
* **CGPA 4.50 – 5.00** → Good Academic Standing / First Class Honours
* **CGPA 3.50 – 4.49** → Good Academic Standing / Second Class Upper Division (2:1)
* **CGPA 2.50 – 3.49** → Good Academic Standing / Second Class Lower Division (2:2)
* **CGPA 1.00 – 2.49** → Good Academic Standing / Third Class Honours

### 2. Academic Deficiency & Withdrawal Thresholds
* **CGPA 0.75 – 0.99 at a semester checkpoint** → **PROBATION** (`STATUS: ON PROBATION`)
* **CGPA 0.50 – 0.74** → eligible for a **W/P programme-withdrawal recommendation**; this is not an official `WITHDRAWN` status until Senate approves it.
* **CGPA 0.00 – 0.49** → eligible for a **W/U university-withdrawal recommendation**; this is not an official `WITHDRAWN` status until Senate approves it.

### 3. Consecutive Probation Rule
* **Two (2) consecutive academic semesters with CGPA 0.75–0.99 at each semester checkpoint → recommend W/P for Senate review**, even if a later CGPA improves. This is a recommendation only; do not change institutional status before Senate approval.

### 4. Broadsheet Remarks & Status Display Rules (Print SR4)
* **Clean Pass (CGPA ≥ 1.00, no failed courses):** `PASS` (no `STATUS:` line)
* **Deficiency (CGPA ≥ 1.00 with failed courses):** `REPEAT: [failed courses]` (no `STATUS:` line)
* **Provisional passing retake:** In a provisional staff broadsheet, do not list a course as `REPEAT` when its matching result is passing but unreleased; label it `PROVISIONAL PASS — AWAITING RELEASE` with the current approval stage. Keep the carry-over record active and clear it only after successful release. This display rule does not change official GPA, progression, or student status.
* **On Probation (0.75 ≤ CGPA < 1.00):** `REPEAT: [failed courses]` (if any) + `STATUS: ON PROBATION`
* **Programme withdrawal recommendation pending Senate:** show the applicable academic standing/recommendation only in authorized staff review; do not print or show an official withdrawn status.
* **University withdrawal recommendation pending Senate:** show the applicable academic standing/recommendation only in authorized staff review; do not print or show an official withdrawn status.
* **Senate-approved withdrawal:** show the official status, effective session/date, and Senate reference while retaining historical results.
* **Official Administrative Withdrawal:** `REPEAT: [failed courses]` (if any) + `STATUS: [Official Label]` + Session + Effective Date + Senate Ref

---

## API / Routes

### Public Routes (web.php)
- `/` - Landing page
- `/login` - Login page
- `/register` - Registration page
- `/password/reset` - Password reset

### Admin Routes (admin.php) — middleware: auth, role:admin
- `/admin/dashboard` - Admin dashboard
- `/admin/settings#student-recovery` - Student/applicant account recovery for Admin and CIT users (`cit` role or capability)
- `/admin/manage-capabilities` - Assign/revoke multi-role staff capabilities
- `/admin/course-allocations` - Allocate department courses to lecturers

### HOD Routes (hod.php) — middleware: auth, role:hod
- `/hod/dashboard` - HOD dashboard
- `/hod/results-review` - Deprecated legacy review page; the UG result approval workflow is Lecturer → Coordinator → Exam Officer

### Lecturer Routes (lecturer.php) — middleware: auth, capability:lecturer
- `/lecturer/dashboard` - Allocated courses overview
- `/lecturer/result-entry/{courseAllocation}` - Inline score entry, CSV export/import, submit to the assigned Coordinator

### Exam Officer Routes (exam_officer.php) — middleware: auth, capability:exam_officer
- `/exam-officer/dashboard` - Exam officer dashboard
- `/exam-officer/results-review` - Faculty-wide grade auditing and official result release

### Student Routes (student.php) — middleware: auth, role:student
- `/student/dashboard` - Student portal
- `/student/course-registration` - Course registration
- `/student/course-history` - Academic history

### Authentication Middleware
- `auth` - Require authentication
- `role:admin` - Require admin role
- `role:student` - Require student role
- `role:hod` - Require HOD role
- `capability:lecturer` - Require lecturer capability (via `user_capabilities` table)
- `capability:exam_officer` - Require exam officer capability

### Senate Grade Correction Route
- `/senate-corrections` is a standalone authenticated, verified route protected by `senate_grade_correction`, so an explicitly authorized staff member can use it regardless of account role. Its course-of-study/department filter is limited to the user's granted department scope.
- The correction service independently enforces the capability and its department scope against the student's course-of-study department; scoped access includes shared course results such as GST. The capability management UI excludes student and applicant accounts.

### Historical Course Registration Approval Route
- `/historical-course-registration-approval` is a standalone authenticated, verified route protected by `historical_course_registration.approve`. The service rechecks capability and department scope, supports undergraduate records only, and appends the registration plus an immutable approval audit row for the original session. The session selector uses recorded registrations, results, lecturer allocations, and the current session setting. It never edits or deletes an existing registration or changes the result approval chain.

---

## Backend Architecture

### Business Logic Location
```
Controller
  ↓
Form Request (validation)
  ↓
Service (business logic)
  ↓
Model (data access)
  ↓
Database
```

### Important Architectural Conventions
- Use Livewire components for interactive UI
- Use Policies for authorization
- Use Enums for fixed values (roles, statuses)
- Use UUID for user primary keys
- Follow Laravel naming conventions

---

## Payments

### Payment Provider
- Remita (via RRR)
- Integration through transaction system

### Payment Flow
```
Create Payment Transaction
  ↓
Generate RRR
  ↓
User Pays via Remita
  ↓
Callback/Webhook
  ↓
Verify Transaction
  ↓
Update Transaction Status
  ↓
Update Business Record (application/course registration)
  ↓
Generate Receipt
```

### Database Records
- `transactions` table stores payment data
- `RRR` field for Remita reference
- Status tracking (pending, approved, activated)

---

## File Uploads and Storage

### Upload Locations
- `storage/app/public/profile` - Profile pictures
- `storage/app/public/certificates` - Certificate uploads
- `storage/app/public/olevel` - O-level documents
- `storage/app/public/post-utme` - Post-UTME documents

### Storage Disks
- `local` - Local storage
- `public` - Publicly accessible files (via storage link)

### File Naming
- Stored with unique names
- Original filename preserved in database

### Validation
- Image files: jpg, jpeg, png, bmp, tiff (max 4MB)
- Documents: pdf, doc, docx (varies by upload type)

### Database Reference vs Physical File
- Database stores file path
- Physical file in storage directory
- Both must be deleted together

---

## External Services / Integrations

### Integration: Remita Payment Gateway
**Purpose:** Fee payment processing
**Used By:** Transaction system
**Authentication:** API credentials in .env
**Environment Variables:** `REMITA_MERCHANT_ID`, `REMITA_API_KEY`
**Endpoints:** Remita payment API
**Request Flow:** Generate RRR → User pays → Callback verification
**Response Handling:** Update transaction status
**Failure Handling:** Retry mechanism, error logging
**Important Files:** Transaction model, payment controllers

### Integration: MailerSend
**Purpose:** Email notifications
**Used By:** Password reset, notifications
**Authentication:** API key in .env
**Environment Variables:** `MAILERSEND_API_KEY`
**Important Files:** Notification classes

---

## Scheduled Tasks / Cron

### Current Scheduled Tasks
- Remita payment checks run hourly.
- Reports, notifications, and default/Remita queue workers run every minute and stop when their queues are empty.
- Queue workers restart daily at 03:00.
- Encrypted backup sync, cleanup, and monitoring run at 01:00, 02:00, and 02:30 only when the backup password is configured.
- Carry-over retakes are processed during an eligible later course-registration session, not by a scheduled job and not when the failed result is released.

---

## Configuration & Environment

### Important Environment Variables
```
APP_ENV=production
APP_URL=https://your-domain.com
DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=admission
DB_USERNAME=<configured>
DB_PASSWORD=<configured>
MAIL_MAILER=mailersend
MAILERSEND_API_KEY=<configured>
REMITA_MERCHANT_ID=<configured>
REMITA_API_KEY=<configured>
```

---

## Deployment

### Hosting Provider
- Shared hosting or VPS (no specific provider documented)

### Server
- Linux-based server
- Apache or Nginx web server

### PHP Version
- PHP ^8.3

### Database Server
- MySQL 5.7+ or 8.0+

### Domain
- Configured in APP_URL

### Document Root
- `/public` directory

### Storage
- `storage/app` for file uploads
- Storage symlink to `public/storage`

### SSL
- Configured on web server

### Deployment Process
- Direct deployment (no Git/staging)
- Manual backup before changes
- Composer install on server
- Migration execution with --force flag
- Config caching

### Important: No Git/Staging
This system does NOT use Git or staging environment. All deployments are direct to production using manual backup and deployment procedures documented in `PRODUCTION_PACKAGE_DEDUCTION.md`.

---

## Development Setup

### Minimum Steps
```bash
# Clone repository
git clone <repository-url>
cd admission

# Install dependencies
composer install
npm install

# Configure environment
cp .env.example .env
php artisan key:generate

# Create database
mysql -u root -p
CREATE DATABASE admission;

# Run migrations
php artisan migrate

# Create storage link
php artisan storage:link

# Build frontend
npm run build

# Start server
php artisan serve
```

### Required Software
- PHP ^8.3
- Composer
- MySQL
- Node.js & NPM

### Testing
```bash
php artisan test
```

---

## Important Files

| File | Why It Matters |
|---|---|
| `app/Enums/Role.php` | Defines all user roles |
| `app/Models/User.php` | User model with UUID and relationships |
| `app/Policies/UserPolicy.php` | User authorization rules |
| `database/migrations/2014_10_12_000000_create_users_table.php` | Users table schema |
| `routes/web.php` | Public routes |
| `routes/admin.php` | Admin routes |
| `routes/student.php` | Student routes |
| `routes/hod.php` | HOD routes |

---

## Code Navigation Map

### If you need to change...

#### Authentication
Look at:
- `app/Models/User.php`
- `app/Http/Middleware/Authenticate.php`
- `app/Http/Livewire/Auth/`

#### User permissions
Look at:
- `app/Policies/UserPolicy.php`
- `app/Policies/RolePolicy.php`
- `app/Enums/Role.php`

#### Applications
Look at:
- `app/Models/ProposedCourse.php`
- `app/Http/Livewire/Applications/`
- `routes/web.php`

#### Payments
Look at:
- `app/Models/Transaction.php`
- `app/Http/Livewire/Transactions/`
- Payment controllers

#### File uploads
Look at:
- `app/Models/CertificateUpload.php`
- `app/Models/OlevelSubjectGrade.php`
- Storage configuration in `config/filesystems.php`

#### Database
Look at:
- `database/migrations/`
- `app/Models/`

---

## Known Problems

### Legacy transaction column types
`transactions.amount` and `transactions.date` remain strings in the original schema. Any type migration is a separate production-data task; inspect the live schema and values before proposing or running one.

### Database indexes
Later migrations added selected composite indexes. Do not assume every foreign key is indexed; inspect the current schema and query plan for the affected path before adding indexes.

---

## Technical Decisions

### Decision: UUID for User Primary Keys
User model uses UUID for primary keys instead of auto-increment integers.
**Reason:** Better security, prevents enumeration attacks
**Impact:** All foreign keys to users are UUIDs

### Decision: Role-based Access Control
Authorization handled through Policies and middleware.
**Reason:** Flexible, maintainable, Laravel standard
**Impact:** All role checks use Policies

### Decision: Livewire for Frontend
Interactive UI components built with Livewire.
**Reason:** No need for separate API, Laravel-native, reactive
**Impact:** All interactive forms use Livewire components

### Decision: No Git/Staging for Production
Direct deployment to production without version control.
**Reason:** User's current setup
**Impact:** Requires careful backup procedures before changes

---

## Do Not Break These Rules

- Do not change the database schema without checking dependent code
- Do not remove existing fields simply because they appear unused
- Do not change authentication middleware without checking all portals
- Do not expose private uploaded files
- Do not commit environment secrets
- Do not replace existing Livewire patterns unnecessarily
- Do not modify unique constraints without checking for carry-over functionality
- Do not deploy to production without backup (CRITICAL - no Git/staging)
- Do not run migrations without --force flag in production
- Do not install packages without testing locally first
- Do not change data types without production-safe migration plan

---

## Current Project State

### Completed
- User authentication and authorization
- Role-based access control
- Application submission workflow
- Document upload system
- Fee payment processing
- Course registration system
- Academic detail management
- Department and programme management
- O-level result management
- UG result entry, Coordinator review, Exam Officer release, student result viewing, transcripts, reports, and workflow notifications
- Course-version snapshots and UG snapshot-aware academic reporting
- Authorized historical UG course-registration correction with verified snapshots, immutable approval audit, and original-session course history/result-entry integration
- Phase 6 undergraduate graduation and student-status workflows, including withdrawal/reinstatement management UI, performance optimizations, and disciplinary audit integration
- Phase 7 UG disciplinary enforcement
- Undergraduate deferment is recorded in the Student Status Management workflow as an authorized, Senate-referenced, time-bounded status. While effective it blocks status-gated academic activity and is excluded from active cohorts; after its end date, prior active eligibility resumes while the status history remains.
- Admin-managed, institution-wide course replacement mappings for UG carry-over retakes
- Admin-controlled course-offering retirement that preserves historical registrations and results
- Phase 9 TALL stack performance optimizations (Quick Wins, Tasks 9.1–9.7, and StudentStatusManagement candidate query scoping and dropdown caching)

### In Progress
- Result history integrity: Phase 5 follow-up Task 5.5 is implemented and regression tests are added; test execution is pending. For UG, use result-attempt snapshots first, linked `registered_courses` snapshots second, and current `student_courses` data only when both snapshots are missing. Preserve PG and payment workflows.
- Carry-over retake registration: Phase 5 follow-up Task 5.6 is in progress. The registration screen can process outstanding retakes in a later eligible session, but the task remains incomplete pending official changed-unit GPA/CGPA policy confirmation and the roadmap's remaining verification. Preserve failed-attempt snapshots; require stable identity or approved course mapping for changed offerings, route ambiguous matches to department review, create a new retake snapshot, and follow approved unit-load policies. Keep PG and payment flows unchanged.
- Senate Grade Correction: Phase 8 has individual and bulk correction flows, immutable correction records, and a staff ledger with session, department/course, student, reference, and officer search. Audited reversal/supersession, full consumer verification, and integration coverage remain open.

### Technical Debt
- Convert legacy transaction amount/date fields through a separately reviewed production-safe migration.
- Complete the current Phase 5 and Phase 8 follow-ups listed above.
- Confirm notification migrations and queue processing are deployed and working in each target environment.

---

## Instructions for AI Coding Agents

Before modifying code:

1. Read this file completely
2. Identify the relevant module
3. Check the referenced files
4. Understand the existing workflow
5. Check database relationships and permissions
6. Check whether the change affects API/mobile/frontend consumers
7. Make the smallest safe change
8. Preserve existing architecture and conventions
9. Run relevant tests
10. Report files changed and why

### Important for This Project

**CRITICAL:** This system is in production with NO Git/staging environment.

**Before ANY production change:**
1. Create full database backup
2. Test changes locally
3. Review production deployment guide: `PRODUCTION_PACKAGE_DEPLOYMENT.md`
4. Use maintenance mode during critical changes
5. Have rollback plan ready

**Do not:**
- Invent architecture
- Duplicate existing services
- Bypass authorization
- Expose secrets
- Modify unrelated features
- Perform destructive database operations without explicit instruction
- Silently change business rules
- Deploy without backup
- Run migrations without --force flag in production

**Production-Specific Rules:**
- Always backup before any change
- Use direct deployment method (no Git)
- Test locally first
- Follow production-safe guides
- Monitor for 24 hours after deployment

---

## Related Documentation

For detailed information on specific topics, refer to:

- **SYSTEM_DOCUMENTATION.md** - Complete system architecture and database schema
- **RESULT_PROCESSING_EXTENSION_PLAN.md** - Detailed plan for Student MIS extension
- **COURSE_VERSIONING_DATA_INTEGRITY.md** - Course versioning system design
- **DATABASE_OPTIMIZATION_PRODUCTION_SAFE.md** - Production-safe database fixes
- **DATABASE_BACKUP_STRATEGY.md** - Backup and recovery procedures
- **PRODUCTION_PACKAGE_DEPLOYMENT.md** - Safe package deployment without Git/staging

---

**Maintenance Rule:** Whenever a significant architectural, database, workflow, permission, API, deployment, or feature change is made, update this AGENT_CONTEXT.md file to keep it synchronized with the codebase.
