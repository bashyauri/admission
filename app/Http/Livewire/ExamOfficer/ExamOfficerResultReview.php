<?php

declare(strict_types=1);

namespace App\Http\Livewire\ExamOfficer;

use App\Models\CourseAllocation;
use App\Models\CarryOverCourse;
use App\Models\Department;
use App\Models\DepartmentCourse;
use App\Models\RegisteredCourse;
use App\Models\Result;
use App\Models\ResultApproval;
use App\Models\StudentLevel;
use App\Models\User;
use App\Services\AcademicLevelService;
use App\Services\CarryOverRegistrationService;
use App\Services\GradeCalculationService;
use App\Services\StudentStatusService;
use App\Services\ResultWorkflowNotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;

class ExamOfficerResultReview extends Component
{
    use LivewireAlert;

    // ── Academic Filter Context ───────────────────────────────────────────────

    public string $selectedSession = '';

    public string $selectedSemester = 'first';

    public array $availableSessions = [];

    public $selectedDepartmentId = 'all';

    public string $selectedLevel = 'all';

    public array $availableDepartments = [];
    public int $pendingCoordinatorCount = 0;

    // ── Inspection State ──────────────────────────────────────────────────────

    public $selectedCourseId = null;

    public ?DepartmentCourse $inspectingCourse = null;

    public array $studentsWithResults = [];

    public string $searchQuery = '';

    public string $statusFilter = 'all';

    // ── Rejection Modal ───────────────────────────────────────────────────────

    public bool $showRejectModal = false;

    public string $rejectionReason = '';


    // =========================================================================
    // MOUNT
    // =========================================================================

    public function mount(): void
    {
        $user = Auth::user();

        if (! $user || ! $user->canActAsExamOfficer()) {
            abort(403, 'Unauthorized access to Exam Officer Result Review.');
        }

        /*
         * Departments remain available globally.
         */
        $this->availableDepartments = Department::query()
            ->orderBy('name')
            ->get()
            ->toArray();


        /*
         * Academic sessions come from ACTUAL STUDENT REGISTRATIONS.
         *
         * registered_courses.academic_session is the source of truth.
         */
        $this->availableSessions = DB::table('registered_courses')
            ->whereNotNull('academic_session')
            ->where('academic_session', '!=', '')
            ->distinct()
            ->orderByDesc('academic_session')
            ->pluck('academic_session')
            ->map(fn ($session) => (string) $session)
            ->values()
            ->toArray();


        /*
         * Default to the most recent academic session that actually
         * has student registrations.
         */
        $this->selectedSession = $this->availableSessions[0] ?? '';

        $this->loadStudentScores();
    }


    // =========================================================================
    // FILTER EVENTS
    // =========================================================================

    public function updatedSelectedSession(): void
    {
        $this->selectedCourseId = null;
        $this->inspectingCourse = null;
        $this->studentsWithResults = [];
    }

    public function updatedSelectedSemester(): void
    {
        $this->selectedCourseId = null;
        $this->inspectingCourse = null;
        $this->studentsWithResults = [];
    }

    public function updatedSelectedDepartmentId(): void
    {
        $this->selectedCourseId = null;
        $this->inspectingCourse = null;
        $this->studentsWithResults = [];
    }

    public function updatedSelectedLevel(): void
    {
        $this->selectedCourseId = null;
        $this->inspectingCourse = null;
        $this->studentsWithResults = [];
    }

    public function updatedSearchQuery(): void
    {
        $this->selectedCourseId = null;
        $this->inspectingCourse = null;
    }

    public function updatedStatusFilter(): void
    {
        $this->selectedCourseId = null;
        $this->inspectingCourse = null;
    }


    // =========================================================================
    // COURSE INSPECTION
    // =========================================================================

    public function inspectCourse($departmentCourseId): void
    {
        /*
         * Only allow inspection of a course that actually has
         * Coordinator-approved or already released results for
         * the selected session/semester.
         */
        $exists = Result::query()
            ->join(
                'registered_courses as rc',
                'rc.id',
                '=',
                'results.registered_course_id'
            )
            ->where('results.department_course_id', $departmentCourseId)
            ->where('results.academic_session', $this->selectedSession)
            ->where('rc.academic_session', $this->selectedSession)
            ->where('results.semester', $this->selectedSemester)
            ->whereIn(
                'results.status',
                [
                    'exam_officer_approved',
                    'released',
                ]
            )
            ->when($this->selectedLevel !== 'all', fn ($query) => $this->applyJoinedLevelFilter($query, 'rc'))
            ->exists();

        if (! $exists) {
            $this->alert(
                'info',
                'No Coordinator-approved results are available for this course in the selected session and semester.'
            );

            return;
        }

        $this->selectedCourseId = $departmentCourseId;

        $this->inspectingCourse = DepartmentCourse::with([
            'studentCourse',
            'department',
        ])->find($departmentCourseId);

        $this->loadStudentScores();
    }


    public function closeInspection(): void
    {
        $this->selectedCourseId = null;
        $this->inspectingCourse = null;
        $this->studentsWithResults = [];
    }


    // =========================================================================
    // LOAD STUDENT SCORES
    // =========================================================================

    public function loadStudentScores(): void
    {
        if (! $this->selectedCourseId || ! $this->selectedSession) {
            $this->studentsWithResults = [];

            return;
        }

        /*
         * Get ONLY students who actually registered for:
         *
         * selected course
         * selected academic session
         */
        $registered = RegisteredCourse::with([
            'academicDetail.user',
        ])
            ->where('department_course_id', $this->selectedCourseId)
            ->where('academic_session', $this->selectedSession)
            ->when($this->selectedLevel !== 'all', fn ($query) => $this->applyRelationLevelFilter($query, 'registered_courses'))
            ->get();


        /*
         * Get results for the selected session + semester.
         *
         * Join registered_courses so the result must belong to
         * an actual registration in the selected session.
         */
        $results = Result::query()
            ->join(
                'registered_courses as rc',
                'rc.id',
                '=',
                'results.registered_course_id'
            )
            ->where('results.department_course_id', $this->selectedCourseId)
            ->where('results.academic_session', $this->selectedSession)
            ->where('rc.academic_session', $this->selectedSession)
            ->where('results.semester', $this->selectedSemester)
            ->whereIn(
                'results.status',
                [
                    'exam_officer_approved',
                    'released',
                ]
            )
            ->when($this->selectedLevel !== 'all', fn ($query) => $this->applyJoinedLevelFilter($query, 'rc'))
            ->select('results.*')
            ->get()
            ->keyBy('user_id');


        $rows = [];

        foreach ($registered as $reg) {

            $userId = $reg->academicDetail->user_id ?? null;

            if (! $userId) {
                continue;
            }

            $result = $results[$userId] ?? null;

            /*
             * IMPORTANT:
             *
             * Do not display a registered student in the EO
             * score inspection table unless there is a
             * Coordinator-approved/released result.
             */
            if (! $result) {
                continue;
            }

            $rows[] = [
                'user_id' => $userId,

                'matric_no' =>
                    $reg->academicDetail->matric_no ?? 'N/A',

                'name' => trim(
                    ($reg->academicDetail->user->surname ?? '')
                    . ' '
                    . ($reg->academicDetail->user->firstname ?? '')
                    . ' '
                    . ($reg->academicDetail->user->m_name ?? '')
                ),

                'ca_score' => $result->ca_score,

                'exam_score' => $result->exam_score,

                'total_score' => $result->total_score,

                'grade' => $result->grade ?? '-',

                'grade_point' => $result->grade_point ?? '-',

                'status' => $result->status,

                'remarks' => $result->remarks,
            ];
        }

        $studentUsers = $registered->map(fn ($registration) => $registration->academicDetail?->user)->filter()->keyBy('id');
        $institutionalStatuses = app(StudentStatusService::class)->getCurrentStatuses(
            $studentUsers->filter(fn (User $student) => $student->isUndergraduate())->keys(),
        );
        $statusGate = Gate::forUser(Auth::user());
        foreach ($rows as &$row) {
            $student = $studentUsers->get($row['user_id']);
            $status = $student?->isUndergraduate() ? $institutionalStatuses->get($student->id) : null;
            $row['institutional_status'] = $status
                ? ($statusGate->allows('student-status.view', $student)
                    ? $status->status->label()
                    : 'Status restricts new result entry')
                : null;
        }
        unset($row);

        /*
         * Sort students naturally by Matriculation Number in ascending order.
         * If matric_no is missing, sort by student name.
         */
        usort($rows, function ($a, $b) {
            $matricA = (string) ($a['matric_no'] ?? '');
            $matricB = (string) ($b['matric_no'] ?? '');

            if ($matricA !== 'N/A' && $matricB !== 'N/A') {
                $cmp = strnatcasecmp($matricA, $matricB);
                if ($cmp !== 0) {
                    return $cmp;
                }
            }

            return strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        });

        $this->studentsWithResults = $rows;
    }


    // =========================================================================
    // RELEASE COURSE RESULTS
    // =========================================================================

    public function releaseCourseResults($courseId = null): void
    {
        $targetCourseId = $courseId ?? $this->selectedCourseId;

        if (! $targetCourseId) {
            return;
        }

        $session = $this->selectedSession;
        $semester = $this->selectedSemester;


        /*
         * ONLY release results where:
         *
         * 1. Result belongs to selected session
         * 2. Registration belongs to selected session
         * 3. Semester matches
         * 4. Coordinator has approved the result
         */
        $results = Result::with([
            'user.academicDetail',
            'registeredCourse',
            'departmentCourse',
        ])
            ->join(
                'registered_courses as rc',
                'rc.id',
                '=',
                'results.registered_course_id'
            )
            ->where(
                'results.department_course_id',
                $targetCourseId
            )
            ->where(
                'results.academic_session',
                $session
            )
            ->where(
                'rc.academic_session',
                $session
            )
            ->where(
                'results.semester',
                $semester
            )
            ->where(
                'results.status',
                'exam_officer_approved'
            )
            ->when($this->selectedLevel !== 'all', fn ($query) => $this->applyJoinedLevelFilter($query, 'rc'))
            ->select('results.*')
            ->get();


        if ($results->isEmpty()) {

            $this->alert(
                'info',
                'No Coordinator-approved results ready for release in this course.'
            );

            return;
        }


        $gradeService = new GradeCalculationService();

        $carryOverService = new CarryOverRegistrationService();


        // ─────────────────────────────────────────────────────────────────────
        // Update results to released
        // ─────────────────────────────────────────────────────────────────────

        Result::query()
            ->join(
                'registered_courses as rc',
                'rc.id',
                '=',
                'results.registered_course_id'
            )
            ->where(
                'results.department_course_id',
                $targetCourseId
            )
            ->where(
                'results.academic_session',
                $session
            )
            ->where(
                'rc.academic_session',
                $session
            )
            ->where(
                'results.semester',
                $semester
            )
            ->where(
                'results.status',
                'exam_officer_approved'
            )
            ->update([
                'results.status' => 'released',
                'results.exam_officer_approved_by' => Auth::id(),
                'results.exam_officer_approved_at' => now(),
            ]);


        // ─────────────────────────────────────────────────────────────────────
        // Process GPA / Carry Over
        // ─────────────────────────────────────────────────────────────────────

        $deptCourse = DepartmentCourse::find($targetCourseId);

        $uniqueUsers = $results
            ->pluck('user')
            ->filter()
            ->unique('id');


        foreach ($results as $result) {

            $freshResult = Result::find($result->id);

            if (! $freshResult) {
                continue;
            }

            if ((float) $freshResult->total_score >= 40.0) {

                $carryOverService->processResultClearance(
                    $freshResult
                );

            } else {

                $carryOverService->recordFailedCourse(
                    $freshResult
                );
            }
        }


        foreach ($uniqueUsers as $studentUser) {

            $gradeService->processAndSaveGpaRecord(
                $studentUser,
                $session,
                $semester
            );
        }


        // ─────────────────────────────────────────────────────────────────────
        // Audit
        // ─────────────────────────────────────────────────────────────────────

        ResultApproval::create([
            'department_id' => $deptCourse?->department_id,
            'academic_session' => $session,
            'semester' => $semester,
            'approval_level' => 'exam_officer',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'status' => 'released',
            'comments' =>
                "Exam Officer released {$results->count()} result(s) "
                . "for course ID {$targetCourseId}. "
                . "GPAs and Carry-Overs updated.",
        ]);


        $this->alert(
            'success',
            "{$results->count()} result(s) released successfully! "
            . "Student GPAs and carry-overs have been recalculated."
        );


        if ($this->selectedCourseId) {
            $this->loadStudentScores();
        }
    }


    // =========================================================================
    // REJECTION
    // =========================================================================

    public function openRejectModal(): void
    {
        $this->rejectionReason = '';
        $this->showRejectModal = true;
    }


    public function closeRejectModal(): void
    {
        $this->showRejectModal = false;
        $this->rejectionReason = '';
    }


    public function rejectCourseResults(): void
    {
        if (!Auth::user()?->canActAsExamOfficer()) {
            abort(403, 'Unauthorized access to Exam Officer Result Review.');
        }

        if (! $this->selectedCourseId) {
            return;
        }

        $this->rejectionReason = trim($this->rejectionReason);
        $this->validate([
            'rejectionReason' => 'required|min:5|max:500',
        ], [
            'rejectionReason.required' =>
                'Please provide a reason for returning results to the Coordinator.',

            'rejectionReason.min' =>
                'The reason must be at least 5 characters long.',
        ]);

        $returnReason = $this->rejectionReason;


        $session = $this->selectedSession;

        $semester = $this->selectedSemester;


        /* Return results awaiting release or already released to students. */
        $returnQuery = Result::query()
            ->join(
                'registered_courses as rc',
                'rc.id',
                '=',
                'results.registered_course_id'
            )
            ->where(
                'results.department_course_id',
                $this->selectedCourseId
            )
            ->where(
                'results.academic_session',
                $session
            )
            ->where(
                'rc.academic_session',
                $session
            )
            ->where(
                'results.semester',
                $semester
            )
            ->whereIn('results.status', ['exam_officer_approved', 'released']);

        $returnedResults = Result::query()
            ->whereIn('id', (clone $returnQuery)->select('results.id'))
            ->with(['coordinator.user', 'user'])
            ->get(['id', 'coordinator_id', 'user_id', 'status']);

        // Post-release recall is part of the UG result workflow; leave PG releases untouched.
        $returnedResults = $returnedResults
            ->filter(fn (Result $result): bool => $result->status !== 'released' || $result->user?->isUndergraduate())
            ->values();

        if ($returnedResults->isEmpty()) {
            $this->alert('info', 'No Coordinator-approved or released results are available to return for this course.');

            return;
        }

        $releasedResultIds = $returnedResults
            ->where('status', 'released')
            ->modelKeys();
        $updatedCount = 0;
        DB::transaction(function () use ($returnedResults, $releasedResultIds, $session, $semester, $returnReason, &$updatedCount): void {
            $updatedCount = Result::query()
                ->whereIn('id', $returnedResults->modelKeys())
                ->whereIn('status', ['exam_officer_approved', 'released'])
                ->update([
                    'status' => 'submitted',
                    'coordinator_approved_by' => null,
                    'coordinator_approved_at' => null,
                    'exam_officer_approved_by' => null,
                    'exam_officer_approved_at' => null,
                    'remarks' => '[Exam Officer]: '.$returnReason,
                ]);

            if ($updatedCount === 0) {
                return;
            }

            if ($releasedResultIds !== []) {
                CarryOverCourse::query()
                    ->whereIn('cleared_result_id', $releasedResultIds)
                    ->update([
                        'is_cleared' => false,
                        'cleared_at' => null,
                        'cleared_result_id' => null,
                        'retake_session' => null,
                        'retake_semester' => null,
                        'registration_status' => 'pending',
                    ]);
            }

            $deptCourse = DepartmentCourse::find($this->selectedCourseId);
            ResultApproval::create([
                'department_id' => $deptCourse?->department_id,
                'academic_session' => $session,
                'semester' => $semester,
                'approval_level' => 'exam_officer',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'status' => 'rejected',
                'comments' => $returnReason,
            ]);

            $gradeService = app(GradeCalculationService::class);
            foreach ($returnedResults->pluck('user')->filter()->unique('id') as $student) {
                if (!$student->isUndergraduate()) {
                    continue;
                }

                $periods = Result::query()
                    ->where('user_id', $student->id)
                    ->where('status', 'released')
                    ->where(function ($query) use ($session, $semester): void {
                        $query->where('academic_session', '>', $session)
                            ->orWhere(function ($sameSession) use ($session, $semester): void {
                                $sameSession->where('academic_session', $session)
                                    ->where(function ($semesterQuery) use ($semester): void {
                                        if (in_array(strtolower($semester), ['first', '1'], true)) {
                                            $semesterQuery->whereIn('semester', ['first', '1', 'second', '2']);
                                        } else {
                                            $semesterQuery->whereIn('semester', ['second', '2']);
                                        }
                                    });
                            });
                    })
                    ->select('academic_session', 'semester')
                    ->distinct()
                    ->get()
                    ->push((object) ['academic_session' => $session, 'semester' => $semester])
                    ->unique(fn ($period) => $period->academic_session.'|'.strtolower((string) $period->semester))
                    ->sort(function ($a, $b): int {
                        $sessionOrder = strcmp((string) $a->academic_session, (string) $b->academic_session);
                        if ($sessionOrder !== 0) {
                            return $sessionOrder;
                        }
                        $rank = fn ($value): int => in_array(strtolower((string) $value), ['first', '1'], true) ? 1 : 2;

                        return $rank($a->semester) <=> $rank($b->semester);
                    });

                foreach ($periods as $period) {
                    $gradeService->processAndSaveGpaRecord($student, (string) $period->academic_session, (string) $period->semester);
                }
            }
        });

        if ($updatedCount === 0) {
            $this->alert('info', 'These results have already changed. Refresh the course list and try again.');

            return;
        }

        $deptCourse = DepartmentCourse::with('studentCourse')->find($this->selectedCourseId);


        $this->showRejectModal = false;

        $this->rejectionReason = '';


        $this->alert(
            'warning',
            "{$updatedCount} result(s) returned to Coordinator for revision."
        );

        $eventKey = 'exam-officer-return:'.hash('sha256', $returnedResults->pluck('id')->implode('|').now()->format('U.u'));
        $context = [
            'course' => trim(($deptCourse?->studentCourse?->code ?? '').' '.($deptCourse?->studentCourse?->title ?? '')),
            'session' => $session,
            'semester' => $semester,
            'reason' => $returnReason,
            'action' => 'Coordinate correction with the Lecturer, then resubmit the results for Exam Officer review.',
        ];
        app(ResultWorkflowNotificationService::class)->notify(
            $returnedResults->pluck('coordinator.user')->filter()->unique('id')->values(),
            'exam_officer_return',
            $eventKey.':coordinator',
            'Results returned for Coordinator action',
            'The Exam Officer returned course results, including any previously released results, for Coordinator review. Coordinate corrections with the Lecturer.',
            url('/coordinator/result-review'),
            $context
        );


        $this->loadStudentScores();
    }


    // =========================================================================
    // RENDER
    // =========================================================================

    public function render()
    {
        $session = $this->selectedSession;

        $semester = $this->selectedSemester;

        $deptId = $this->selectedDepartmentId;

        $levelRows = DB::table('results as r')
            ->join('registered_courses as rc', 'rc.id', '=', 'r.registered_course_id')
            ->join('student_levels as sl', 'sl.id', '=', 'rc.student_level_id')
            ->join('academic_details as ad', 'ad.id', '=', 'rc.academic_detail_id')
            ->join('department_courses as dc', 'dc.id', '=', 'r.department_course_id')
            ->whereNull('r.deleted_at')->where('r.academic_session', $session)
            ->where('rc.academic_session', $session)->where('r.semester', $semester)
            ->whereIn('r.status', ['exam_officer_approved', 'released'])
            ->when($deptId !== 'all' && ! empty($deptId), fn ($q) => $q->where('dc.department_id', $deptId))
            ->select('rc.student_level_id', 'sl.level', 'ad.programme_id')
            ->distinct()->get();

        $levelService = app(AcademicLevelService::class);
        $availableLevels = $levelRows
            ->map(fn ($row) => [
                'value' => $row->programme_id . ':' . $row->student_level_id,
                'name' => $levelService->displayLabel(new StudentLevel(['level' => $row->level]), (int) $row->programme_id),
            ])
            ->unique('value')
            ->sort(fn ($a, $b) => strnatcasecmp($a['name'], $b['name']))
            ->values()->all();


        /*
         * ONLY show courses that have results approved by the Coordinator (exam_officer_approved)
         * or already released by the Exam Officer (released) for this session and semester.
         *
         * Courses still in draft (pending) or under coordinator review (submitted)
         * belong to the Lecturer and Coordinator workflows and MUST NOT appear here.
         */
        $query = DepartmentCourse::with([
            'studentCourse',
            'department',
        ])
            ->whereHas(
                'results',
                function ($rq) use ($session, $semester) {
                    $rq->whereNull('deleted_at')
                        ->where('academic_session', $session)
                        ->where('semester', $semester)
                        ->whereIn(
                            'status',
                            [
                                'exam_officer_approved',
                                'released',
                            ]
                        );
                }
            );

        // Department filter
        if ($deptId !== 'all' && ! empty($deptId)) {
            $query->where('department_id', $deptId);
        }

        if ($this->selectedLevel !== 'all') {
            $query->whereHas('results', function ($rq) use ($session, $semester) {
                $rq->whereNull('deleted_at')->where('academic_session', $session)->where('semester', $semester)
                    ->whereIn('status', ['exam_officer_approved', 'released'])
                    ->whereHas('registeredCourse', fn ($registration) => $this->applyRelationLevelFilter($registration, 'registered_courses'));
            });
        }

        // Course search
        if ($this->searchQuery) {
            $search = trim($this->searchQuery);
            $query->whereHas(
                'studentCourse',
                function ($sq) use ($search) {
                    $sq->where('code', 'like', '%' . $search . '%')
                        ->orWhere('title', 'like', '%' . $search . '%');
                }
            );
        }

        $departmentCourses = $query
            ->get()
            ->map(
                function ($dc) use ($session, $semester) {
                    // Actual student registrations
                    $totalRegistered = RegisteredCourse::query()
                        ->where('department_course_id', $dc->id)
                        ->where('academic_session', $session)
                        ->count();

                    // Result status counts for Coordinator-approved and Released
                    $resultCounts = Result::query()
                        ->join(
                            'registered_courses as rc',
                            'rc.id',
                            '=',
                            'results.registered_course_id'
                        )
                        ->where('results.department_course_id', $dc->id)
                        ->where('results.academic_session', $session)
                        ->where('rc.academic_session', $session)
                        ->where('results.semester', $semester)
                        ->whereIn('results.status', ['exam_officer_approved', 'released'])
                        ->selectRaw('results.status, COUNT(*) as count')
                        ->groupBy('results.status')
                        ->pluck('count', 'status')
                        ->toArray();

                    // Course allocation
                    $allocation = CourseAllocation::with('lecturer')
                        ->where('department_course_id', $dc->id)
                        ->where('academic_session', $session)
                        ->where('semester', $semester)
                        ->first();

                    $dc->total_registered = $totalRegistered;
                    $dc->coordinator_approved_count = $resultCounts['exam_officer_approved'] ?? 0;
                    $dc->released_count = $resultCounts['released'] ?? 0;
                    $dc->allocated_lecturer = $allocation
                        ? trim(($allocation->lecturer->surname ?? '') . ' ' . ($allocation->lecturer->firstname ?? ''))
                        : 'Unallocated';

                    return $dc;
                }
            );

        /*
         * Filter by selected status tab
         */
        if ($this->statusFilter === 'coordinator_approved') {
            $departmentCourses = $departmentCourses->filter(
                fn ($dc) => $dc->coordinator_approved_count > 0
            );
        } elseif ($this->statusFilter === 'released') {
            $departmentCourses = $departmentCourses->filter(
                fn ($dc) => $dc->released_count > 0
            );
        }

        /*
         * Order courses:
         * 1. Courses requiring action (Ready for Release) first
         * 2. Then ordered alphabetically by Department name
         * 3. Then ordered naturally by Course code
         */
        $departmentCourses = $departmentCourses->sort(function ($a, $b) {
            if ($a->coordinator_approved_count > 0 && $b->coordinator_approved_count === 0) {
                return -1;
            }
            if ($a->coordinator_approved_count === 0 && $b->coordinator_approved_count > 0) {
                return 1;
            }

            $deptCmp = strcasecmp((string) ($a->department->name ?? ''), (string) ($b->department->name ?? ''));
            if ($deptCmp !== 0) {
                return $deptCmp;
            }

            return strnatcasecmp((string) ($a->studentCourse->code ?? ''), (string) ($b->studentCourse->code ?? ''));
        })->values();

        // Metrics for Coordinator-approved queue
        $totalCourses = $departmentCourses->count();
        $awaitingRelease = $departmentCourses->filter(fn ($dc) => $dc->coordinator_approved_count > 0)->count();
        $releasedCount = $departmentCourses->filter(fn ($dc) => $dc->released_count > 0)->count();

        return view(
            'livewire.exam-officer.exam-officer-result-review',
            [
                'departmentCourses' => $departmentCourses,
                'totalCourses' => $totalCourses,
                'awaitingRelease' => $awaitingRelease,
                'releasedCount' => $releasedCount,
                'availableLevels' => $availableLevels,
            ]
        )->layout('layouts.app');
    }

    /** Apply a programme + level selection to a query that already joins registrations as an alias. */
    private function applyJoinedLevelFilter($query, string $registrationAlias): void
    {
        [$programmeId, $levelId] = $this->selectedLevelIds();
        $query->where("{$registrationAlias}.student_level_id", $levelId)
            ->whereExists(fn ($subquery) => $subquery->selectRaw('1')->from('academic_details as level_academic_details')
                ->whereColumn('level_academic_details.id', "{$registrationAlias}.academic_detail_id")
                ->where('level_academic_details.programme_id', $programmeId));
    }

    /** Apply a programme + level selection through Eloquent relations. */
    private function applyRelationLevelFilter($query, string $registrationTable): void
    {
        [$programmeId, $levelId] = $this->selectedLevelIds();
        $query->where("{$registrationTable}.student_level_id", $levelId)
            ->whereHas('academicDetail', fn ($academicDetail) => $academicDetail->where('programme_id', $programmeId));
    }

    /** @return array{int, int} */
    private function selectedLevelIds(): array
    {
        $parts = array_map('intval', explode(':', $this->selectedLevel, 2));
        abort_if(count($parts) !== 2 || $parts[0] < 1 || $parts[1] < 1, 422, 'Invalid academic level filter.');

        return [$parts[0], $parts[1]];
    }
}
