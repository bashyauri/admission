<?php

declare(strict_types=1);

namespace App\Http\Livewire\Student;

use App\Enums\ProgrammesEnum;
use App\Enums\StudentStatus;
use App\Models\Department;
use App\Models\RegisteredCourse;
use App\Models\StudentStatusRecord;
use App\Models\User;
use App\Models\AcademicDetail;
use App\Models\AcademicProgressionRecord;
use App\Models\ResultGpaRecord;
use App\Services\AcademicProgressionService;
use App\Services\AcademicSessionService;
use App\Services\StudentStatusService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;

class StudentStatusManagement extends Component
{
    use LivewireAlert;

    public string $studentSearch = '';
    public ?string $selectedStudentId = null;
    public string $withdrawalType = 'academic';
    public string $studentAction = 'withdrawal';
    public string $reasonCode = 'CONSECUTIVE_PROBATION';
    public string $reason = '';
    public string $academicSession = '';
    public string $semester = '';
    public string $effectiveDate = '';
    public bool $reinstatementEligible = true;
    public string $notes = '';
    public string $dueReviewSession = '';
    public string $dueReviewDepartment = '';
    public string $senateQueueSession = '';
    public string $senateQueueDepartment = '';
    public string $senateQueueType = '';
    public string $senateQueueDateFrom = '';
    public string $senateQueueDateTo = '';
    public array $reviewNotesByRequest = [];
    public ?int $selectedDecisionRecordId = null;
    public bool $showDecisionModal = false;
    public bool $approveDecision = true;
    public bool $decisionIsReinstatement = false;
    public string $senateReference = '';
    public string $senateDecisionDate = '';
    public string $decisionNotes = '';
    public bool $showStatusConfirmation = false;
    public bool $showDelegatedReinstatementModal = false;
    public string $delegatedReinstatementReference = '';
    public string $delegatedReinstatementDate = '';
    public string $delegatedReinstatementReason = '';
    public string $defermentReason = '';
    public string $defermentReference = '';
    public string $defermentStartDate = '';
    public string $defermentEndDate = '';

    protected $paginationTheme = 'tailwind';

    public function mount(): void
    {
        Gate::authorize('student-status.view-any');
        $this->academicSession = app(AcademicSessionService::class)->getAcademicSession(Auth::user());
        $this->effectiveDate = now()->toDateString();
        $this->defermentStartDate = now()->toDateString();
        $this->senateDecisionDate = '';
        $this->delegatedReinstatementDate = now()->toDateString();
    }

    public function updatedStudentSearch(): void
    {
        $this->selectedStudentId = null;
    }

    public function selectStudent(string $studentId): void
    {
        $student = $this->visibleStudentsQuery()->findOrFail($studentId);
        Gate::authorize('student-status.view', $student);
        $this->selectedStudentId = (string) $student->id;
        $canTakeWithdrawalAction = Gate::allows('student-status.recommend', $student)
            || Gate::allows('student-status.process-voluntary', $student)
            || Gate::allows('student-status.process-medical', $student);
        $this->studentAction = $canTakeWithdrawalAction ? 'withdrawal' : 'deferment';
        $this->senateReference = '';
        $this->senateDecisionDate = '';
        $this->withdrawalType = Gate::allows('student-status.recommend', $student)
            ? 'academic'
            : (Gate::allows('student-status.process-voluntary', $student) ? 'voluntary' : 'medical');
    }

    public function clearSelectedStudent(): void
    {
        $this->selectedStudentId = null;
    }

    public function updatedStudentAction(): void
    {
        $this->showStatusConfirmation = false;
        $this->resetValidation();
    }

    public function recordDeferment(): void
    {
        $this->validate([
            'selectedStudentId' => ['required', 'exists:users,id'],
            'academicSession' => ['required', 'regex:/^\\d{4}\\/\\d{4}$/'],
            'defermentReason' => ['required', 'string', 'max:2000'],
            'defermentReference' => ['required', 'string', 'max:100'],
            'defermentStartDate' => ['required', 'date'],
            'defermentEndDate' => ['required', 'date', 'after_or_equal:defermentStartDate'],
        ]);
        $student = $this->visibleStudentsQuery()->findOrFail($this->selectedStudentId);
        Gate::authorize('student-status.process-deferment', $student);

        try {
            app(StudentStatusService::class)->processDeferment(
                user: $student,
                reason: $this->defermentReason,
                academicSession: $this->academicSession,
                effectiveDate: $this->defermentStartDate,
                endDate: $this->defermentEndDate,
                reference: $this->defermentReference,
                processedBy: Auth::user(),
            );
            $this->reset(['defermentReason', 'defermentReference', 'defermentEndDate']);
            $this->selectedStudentId = (string) $student->id;
            $this->alert('success', 'Deferment recorded. Academic activity is blocked for the approved period.');
        } catch (AuthorizationException $exception) {
            throw $exception;
        } catch (\InvalidArgumentException $exception) {
            $this->addError('defermentReason', $exception->getMessage());
        }
    }

    public function beginDelegatedReinstatement(): void
    {
        $student = $this->visibleStudentsQuery()->findOrFail($this->selectedStudentId);
        Gate::authorize('student-status.reinstate-on-behalf-of-senate', $student);
        $currentStatus = app(StudentStatusService::class)->getCurrentStatus($student);
        if (!$currentStatus || !$currentStatus->status->isWithdrawn()) {
            $this->addError('delegatedReinstatementReason', 'This student does not have a current withdrawal status to reinstate from.');
            return;
        }

        $this->resetValidation();
        $this->delegatedReinstatementReference = '';
        $this->delegatedReinstatementDate = now()->toDateString();
        $this->delegatedReinstatementReason = '';
        $this->showDelegatedReinstatementModal = true;
    }

    public function recordDelegatedReinstatement(): void
    {
        $this->validate([
            'selectedStudentId' => ['required', 'exists:users,id'],
            'delegatedReinstatementReference' => ['required', 'string', 'max:100', function ($attribute, $value, $fail) {
                if (!app(StudentStatusService::class)->isValidSenateReference((string) $value)) {
                    $fail('Enter a valid Senate reference.');
                }
            }],
            'delegatedReinstatementDate' => ['required', 'date'],
            'delegatedReinstatementReason' => ['required', 'string', 'max:2000'],
        ]);

        $student = $this->visibleStudentsQuery()->findOrFail($this->selectedStudentId);
        Gate::authorize('student-status.reinstate-on-behalf-of-senate', $student);

        try {
            app(StudentStatusService::class)->recordSenateDelegatedReinstatement(
                student: $student,
                senateReference: $this->delegatedReinstatementReference,
                senateDecisionDate: $this->delegatedReinstatementDate,
                decisionReason: $this->delegatedReinstatementReason,
                processedBy: Auth::user(),
            );
            $this->showDelegatedReinstatementModal = false;
            $this->alert('success', 'Senate-delegated reinstatement recorded. The prior withdrawal history remains preserved.');
        } catch (AuthorizationException $exception) {
            throw $exception;
        } catch (\InvalidArgumentException $exception) {
            $this->addError('delegatedReinstatementReason', $exception->getMessage());
        }
    }

    public function closeDelegatedReinstatementModal(): void
    {
        $this->showDelegatedReinstatementModal = false;
        $this->resetValidation();
    }

    public function createStatusRecord(): void
    {
        $rules = [
            'selectedStudentId' => ['required', 'exists:users,id'],
            'withdrawalType' => ['required', 'in:academic,voluntary,medical'],
            'reasonCode' => ['required_if:withdrawalType,academic', 'nullable', 'string', 'max:80'],
            'reason' => ['required', 'string', 'max:2000'],
            'academicSession' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['nullable', 'in:1,2'],
            'effectiveDate' => ['required', 'date'],
            'reinstatementEligible' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:4000'],
        ];
        $this->validate($rules);

        $student = $this->visibleStudentsQuery()->findOrFail($this->selectedStudentId);
        Gate::authorize('student-status.view', $student);
        $recordSenateDecision = $this->withdrawalType === 'academic'
            && Gate::allows('student-status.record-senate-approved-withdrawal', $student);
        if ($recordSenateDecision) {
            $this->validate([
                'senateReference' => ['required', 'string', 'max:100', function ($attribute, $value, $fail) {
                    if (!app(StudentStatusService::class)->isValidSenateReference((string) $value)) {
                        $fail('Enter a valid Senate reference.');
                    }
                }],
                'senateDecisionDate' => ['required', 'date'],
            ]);
        }

        if (!app(StudentStatusService::class)->isAcademicallyActive($student)) {
            $this->addError('selectedStudentId', 'This student already has a current inactive status. Review the status history before taking another action.');
            return;
        }

        try {
            $semester = $this->semester === '' ? null : (int) $this->semester;
            $service = app(StudentStatusService::class);

            $record = match ($this->withdrawalType) {
                'academic' => (function () use ($service, $student, $semester, $recordSenateDecision) {
                    Gate::authorize('student-status.recommend', $student);
                    if ($recordSenateDecision) {
                        Gate::authorize('student-status.record-senate-approved-withdrawal', $student);
                        return $service->recordSenateApprovedAcademicWithdrawal(
                            user: $student,
                            reasonCode: $this->reasonCode,
                            reason: $this->reason,
                            academicSession: $this->academicSession,
                            senateReference: $this->senateReference,
                            senateDecisionDate: $this->senateDecisionDate,
                            semester: $semester,
                            notes: $this->notes ?: null,
                            processedBy: Auth::user(),
                            effectiveDate: $this->effectiveDate,
                            reinstatementEligible: $this->reinstatementEligible,
                        );
                    }
                    return $service->createWithdrawalRecommendation(
                        user: $student,
                        reasonCode: $this->reasonCode,
                        reason: $this->reason,
                        academicSession: $this->academicSession,
                        semester: $semester,
                        notes: $this->notes ?: null,
                        effectiveDate: $this->effectiveDate,
                        reinstatementEligible: $this->reinstatementEligible,
                    );
                })(),
                'voluntary' => (function () use ($service, $student, $semester) {
                    Gate::authorize('student-status.process-voluntary', $student);
                    return $service->processVoluntaryWithdrawal(
                        user: $student,
                        reason: $this->reason,
                        academicSession: $this->academicSession,
                        semester: $semester,
                        effectiveDate: $this->effectiveDate,
                        processedBy: Auth::user(),
                        reinstatementEligible: $this->reinstatementEligible,
                    );
                })(),
                'medical' => (function () use ($service, $student, $semester) {
                    Gate::authorize('student-status.process-medical', $student);
                    return $service->processMedicalWithdrawal(
                        user: $student,
                        reason: $this->reason,
                        academicSession: $this->academicSession,
                        semester: $semester,
                        effectiveDate: $this->effectiveDate,
                        processedBy: Auth::user(),
                        reinstatementEligible: $this->reinstatementEligible,
                    );
                })(),
            };

            $this->reset(['reason', 'notes', 'senateReference', 'senateDecisionDate']);
            $this->effectiveDate = now()->toDateString();
            $message = $record->senate_decision === StudentStatusService::WORKFLOW_SENATE_APPROVED
                ? 'Academic withdrawal applied successfully.'
                : 'Withdrawal record created. Review its workflow status before submitting it to Senate.';
            $this->alert('success', $message);
            $this->selectedStudentId = (string) $student->id;
            $this->dispatch('student-status-record-created', recordId: $record->id);
        } catch (AuthorizationException $exception) {
            throw $exception;
        } catch (\InvalidArgumentException $exception) {
            $this->addError('reason', $exception->getMessage());
        }
    }

    public function submitRecommendation(int $recordId): void
    {
        $record = $this->findVisibleRecord($recordId);
        Gate::authorize('student-status.submit-for-senate', $record->user);

        try {
            app(StudentStatusService::class)->submitForSenate($record, Auth::user());
            $this->alert('success', 'Withdrawal recommendation submitted to Senate.');
        } catch (\InvalidArgumentException $exception) {
            $this->alert('error', $exception->getMessage());
        }
    }

    public function beginSenateDecision(int $recordId, bool $approved): void
    {
        $record = $this->findVisibleRecord($recordId);
        Gate::authorize('student-status.decide-senate', $record->user);

        $this->selectedDecisionRecordId = $record->id;
        $this->approveDecision = $approved;
        $this->decisionIsReinstatement = false;
        $this->senateReference = '';
        $this->senateDecisionDate = now()->toDateString();
        $this->decisionNotes = '';
        $this->resetValidation(['senateReference', 'senateDecisionDate', 'decisionNotes']);
        $this->showDecisionModal = true;
    }

    public function decideWithdrawal(): void
    {
        $this->validate([
            'selectedDecisionRecordId' => ['required', 'exists:student_status_records,id'],
            'senateReference' => [$this->approveDecision ? 'required' : 'nullable', 'string', 'max:100'],
            'senateDecisionDate' => ['required', 'date'],
            'decisionNotes' => [$this->approveDecision ? 'nullable' : 'required', 'string', 'max:2000'],
        ]);

        $record = $this->findVisibleRecord($this->selectedDecisionRecordId);
        Gate::authorize('student-status.decide-senate', $record->user);

        try {
            $service = app(StudentStatusService::class);
            if ($this->approveDecision) {
                $service->approveWithdrawal(
                    recommendation: $record,
                    senateReference: $this->senateReference,
                    senateDecisionDate: $this->senateDecisionDate,
                    senateDecisionDetails: $this->decisionNotes ?: null,
                    approvedBy: Auth::user(),
                );
                $message = 'Senate approved the withdrawal decision.';
            } else {
                $service->rejectWithdrawal(
                    recommendation: $record,
                    rejectionReason: $this->decisionNotes,
                    senateDecisionDate: $this->senateDecisionDate,
                    rejectedBy: Auth::user(),
                    senateReference: $this->senateReference ?: null,
                );
                $message = 'Senate rejected the withdrawal recommendation. The student remains active.';
            }

            $this->showDecisionModal = false;
            $this->selectedDecisionRecordId = null;
            $this->alert('success', $message);
        } catch (AuthorizationException $exception) {
            throw $exception;
        } catch (\InvalidArgumentException $exception) {
            $this->addError('senateReference', $exception->getMessage());
        }
    }

    public function recordReinstatementReview(int $recordId, string $stage, bool $approved): void
    {
        $record = $this->findVisibleRecord($recordId);
        $ability = strtoupper($stage) === 'DEPARTMENT'
            ? 'student-status.review-department-reinstatement'
            : 'student-status.review-faculty-reinstatement';
        Gate::authorize($ability, $record->user);

        try {
            $notes = trim((string) ($this->reviewNotesByRequest[$recordId] ?? '')) ?: null;
            app(StudentStatusService::class)->reviewReinstatement(
                request: $record,
                stage: $stage,
                approved: $approved,
                reviewedBy: Auth::user(),
                notes: $notes,
            );
            unset($this->reviewNotesByRequest[$recordId]);
            $this->alert('success', strtoupper($stage) . ' reinstatement review recorded.');
        } catch (\InvalidArgumentException $exception) {
            $this->alert('error', $exception->getMessage());
        }
    }

    public function beginReinstatementDecision(int $recordId, bool $approved): void
    {
        $record = $this->findVisibleRecord($recordId);
        Gate::authorize('student-status.decide-senate', $record->user);
        $this->selectedDecisionRecordId = $record->id;
        $this->approveDecision = $approved;
        $this->decisionIsReinstatement = true;
        $this->senateReference = '';
        $this->senateDecisionDate = now()->toDateString();
        $this->decisionNotes = '';
        $this->resetValidation(['senateReference', 'senateDecisionDate', 'decisionNotes']);
        $this->showDecisionModal = true;
    }

    public function decideReinstatement(): void
    {
        $this->validate([
            'selectedDecisionRecordId' => ['required', 'exists:student_status_records,id'],
            'senateReference' => ['required', 'string', 'max:100'],
            'senateDecisionDate' => ['required', 'date'],
            'decisionNotes' => ['nullable', 'string', 'max:2000'],
        ]);

        $record = $this->findVisibleRecord($this->selectedDecisionRecordId);
        Gate::authorize('student-status.decide-senate', $record->user);

        try {
            app(StudentStatusService::class)->processReinstatement(
                request: $record,
                approved: $this->approveDecision,
                senateReference: $this->senateReference,
                senateDecisionDate: $this->senateDecisionDate,
                processedBy: Auth::user(),
                decisionNotes: $this->decisionNotes ?: null,
            );
            $this->showDecisionModal = false;
            $this->selectedDecisionRecordId = null;
            $this->alert('success', $this->approveDecision
                ? 'Senate approved reinstatement. A new reinstated history event was created.'
                : 'Senate rejected the reinstatement request. The withdrawal history remains authoritative.');
        } catch (AuthorizationException $exception) {
            throw $exception;
        } catch (\InvalidArgumentException $exception) {
            $this->addError('senateReference', $exception->getMessage());
        }
    }

    public function closeDecisionModal(): void
    {
        $this->showDecisionModal = false;
        $this->selectedDecisionRecordId = null;
        $this->resetValidation();
    }

    private function visibleStudentsQuery(): Builder
    {
        $actor = Auth::user();
        $query = User::query()
            ->where('role', 'student')
            ->where('programme_id', ProgrammesEnum::Undergraduate->value)
            ->with(['academicDetail.department', 'academicDetail.course', 'academicDetail.studentLevel', 'academicDetail.programme']);

        if (!$actor->isAdmin()) {
            $scopes = $actor->capabilities()
                ->whereIn('capability', ['student_status.view', 'student_status.record_senate_approved_withdrawal', 'student_status.reinstate_on_behalf_of_senate', 'student_status.process_deferment'])
                ->pluck('department_id');

            if (!$scopes->contains(null)) {
                $departmentIds = $scopes->filter()->values();
                $query->whereHas('academicDetail', fn (Builder $academic) => $academic->whereIn('department_id', $departmentIds));
            }
        }

        if (trim($this->studentSearch) !== '') {
            $term = trim($this->studentSearch);
            $like = '%' . $term . '%';
            $normalizedTerm = preg_replace('/[^A-Za-z0-9]/u', '', $term) ?: $term;
            $normalizedLike = '%' . $normalizedTerm . '%';

            $query->where(function (Builder $student) use ($like, $normalizedLike) {
                $student->whereHas('academicDetail', function (Builder $academic) use ($like, $normalizedLike) {
                        $academic->where('matric_no', 'like', $like)
                            ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(LOWER(matric_no), '/', ''), '-', ''), ' ', ''), '.', '') LIKE ?", [strtolower($normalizedLike)]);
                    })
                    ->orWhere('firstname', 'like', $like)
                    ->orWhere('surname', 'like', $like)
                    ->orWhere('m_name', 'like', $like);
            });
        }

        return $query;
    }

    private function findVisibleRecord(int $recordId): StudentStatusRecord
    {
        $record = StudentStatusRecord::with('user.academicDetail')
            ->whereKey($recordId)
            ->whereHas('user', fn (Builder $user) => $user->where('programme_id', ProgrammesEnum::Undergraduate->value))
            ->firstOrFail();

        Gate::authorize('student-status.view', $record->user);
        return $record;
    }

    private function dueForWithdrawalReviewList(): \Illuminate\Support\Collection
    {
        $actor = Auth::user();

        $query = User::query()
            ->where('role', 'student')
            ->where('programme_id', ProgrammesEnum::Undergraduate->value)
            ->with(['academicDetail.department', 'academicDetail.course', 'academicDetail.studentLevel', 'academicProgressionRecords', 'studentStatusRecords', 'gpaRecords'])
            ->select(['id', 'firstname', 'surname', 'm_name', 'role', 'programme_id']);

        if ($this->dueReviewSession !== '') {
            $query->whereHas('academicDetail', fn (Builder $academic) => $academic->where('acad_session', $this->dueReviewSession));
        }

        if ($this->dueReviewDepartment !== '') {
            $query->whereHas('academicDetail', fn (Builder $academic) => $academic->where('department_id', $this->dueReviewDepartment));
        }

        $query->where(function (Builder $sub) {
            $sub->whereHas('academicProgressionRecords', function (Builder $p) {
                $p->whereIn('standing', [
                    AcademicProgressionService::STANDING_PROBATION,
                    AcademicProgressionService::STANDING_REPEAT,
                    AcademicProgressionService::STANDING_WITHDRAWN_PROGRAM,
                    AcademicProgressionService::STANDING_WITHDRAWN_UNIVERSITY,
                ])->orWhere('withdrawal_recommended', true)
                  ->orWhere('cgpa', '<', 1.50);
            })->orWhereHas('gpaRecords', function (Builder $g) {
                $g->where('cumulative_gpa', '<', 1.50);
            });
        });

        $students = $query->limit(50)->get();
        $targetDate = now()->toDateString();

        return $students->filter(function (User $student) use ($actor, $targetDate) {
            if (!$actor->isAdmin() && !Gate::allows('student-status.view', $student)) {
                return false;
            }

            if (!$student->academicDetail) {
                return false;
            }

            $currentStatusRecord = $student->studentStatusRecords
                ->filter(function ($record) use ($targetDate) {
                    $eff = $record->effective_date?->toDateString();
                    $end = $record->end_date?->toDateString();
                    $approved = in_array($record->senate_decision, [StudentStatusService::WORKFLOW_SENATE_APPROVED, 'APPROVED'], true);
                    return $approved
                        && ($eff === null || $eff <= $targetDate)
                        && ($end === null || $end >= $targetDate);
                })
                ->sortByDesc('effective_date')
                ->first();

            if ($currentStatusRecord && !$currentStatusRecord->status->isActive()) {
                return false;
            }

            $existingRecommendation = $student->studentStatusRecords
                ->whereIn('senate_decision', [
                    StudentStatusService::WORKFLOW_RECOMMENDED,
                    StudentStatusService::WORKFLOW_PENDING_SENATE,
                ])
                ->isNotEmpty();

            if ($existingRecommendation) {
                return false;
            }

            $eligibility = app(AcademicProgressionService::class)->evaluateWithdrawalEligibility($student);
            if (($eligibility['eligible'] ?? false) !== true) {
                return false;
            }

            if ($this->dueReviewSession !== '' && ($student->academicDetail?->acad_session ?? '') !== $this->dueReviewSession) {
                return false;
            }

            if ($this->dueReviewDepartment !== '' && (string) ($student->academicDetail?->department_id ?? '') !== (string) $this->dueReviewDepartment) {
                return false;
            }

            return true;
        })->values();
    }

    private function scopedWorkflowRecords(array $decisions, array $statuses): Builder
    {
        $query = StudentStatusRecord::query()
            ->with(['user.academicDetail.department', 'user.academicDetail.studentLevel', 'processedBy'])
            ->whereIn('senate_decision', $decisions)
            ->whereIn('status', $statuses)
            ->whereHas('user', fn (Builder $user) => $user->where('programme_id', ProgrammesEnum::Undergraduate->value));

        $actor = Auth::user();
        if (!$actor->isAdmin()) {
            $scopes = $actor->capabilities()
                ->whereIn('capability', ['student_status.view', 'student_status.record_senate_approved_withdrawal', 'student_status.reinstate_on_behalf_of_senate', 'student_status.process_deferment'])
                ->pluck('department_id');
            if (!$scopes->contains(null)) {
                $departmentIds = $scopes->filter()->values();
                $query->whereHas('user.academicDetail', fn (Builder $academic) => $academic->whereIn('department_id', $departmentIds));
            }
        }

        if ($this->senateQueueSession !== '') {
            $query->where('academic_session', $this->senateQueueSession);
        }
        if ($this->senateQueueDepartment !== '') {
            $query->whereHas('user.academicDetail', fn (Builder $academic) => $academic->where('department_id', $this->senateQueueDepartment));
        }
        $withdrawalStatuses = [
            StudentStatus::ACADEMIC_WITHDRAWAL->value,
            StudentStatus::ACADEMIC_WITHDRAWAL_PROGRAM->value,
            StudentStatus::ACADEMIC_WITHDRAWAL_UNIVERSITY->value,
            StudentStatus::VOLUNTARY_WITHDRAWAL->value,
            StudentStatus::MEDICAL_WITHDRAWAL->value,
        ];
        if (count(array_intersect($statuses, $withdrawalStatuses)) > 0 && $this->senateQueueType !== '') {
            $query->where('status_type', $this->senateQueueType);
        }
        if ($this->senateQueueDateFrom !== '') {
            $query->whereDate('effective_date', '>=', $this->senateQueueDateFrom);
        }
        if ($this->senateQueueDateTo !== '') {
            $query->whereDate('effective_date', '<=', $this->senateQueueDateTo);
        }

        return $query->latest('updated_at');
    }

    public function render()
    {
        $students = $this->studentSearch === '' ? collect() : $this->visibleStudentsQuery()->limit(12)->get();
        $selectedStudent = null;
        $currentStatus = null;
        $history = collect();
        $auditEntries = collect();
        $registrationHistory = collect();
        $progression = null;

        if ($this->selectedStudentId) {
            $selectedStudent = $this->visibleStudentsQuery()->find($this->selectedStudentId);
            if ($selectedStudent) {
                Gate::authorize('student-status.view', $selectedStudent);
                $statusService = app(StudentStatusService::class);
                $currentStatus = $statusService->getCurrentStatus($selectedStudent);
                $history = $statusService->getStatusHistory($selectedStudent);
                if ($selectedStudent->academicDetail) {
                    $registrationHistory = RegisteredCourse::query()
                        ->with('departmentCourse.studentCourse')
                        ->where('academic_detail_id', $selectedStudent->academicDetail->id)
                        ->orderByDesc('academic_session')
                        ->orderByDesc('id')
                        ->limit(12)
                        ->get();
                }
                $progression = app(AcademicProgressionService::class)->determineAcademicStanding($selectedStudent);
                if (Gate::allows('student-status.view-audit')) {
                    $auditEntries = $selectedStudent->studentStatusAuditEntries()->with('actor')->latest('occurred_at')->limit(20)->get();
                }
            }
        }

        $dueForWithdrawalReview = $this->dueForWithdrawalReviewList();

        $allWithdrawalStatuses = [
            StudentStatus::ACADEMIC_WITHDRAWAL->value,
            StudentStatus::ACADEMIC_WITHDRAWAL_PROGRAM->value,
            StudentStatus::ACADEMIC_WITHDRAWAL_UNIVERSITY->value,
            StudentStatus::VOLUNTARY_WITHDRAWAL->value,
            StudentStatus::MEDICAL_WITHDRAWAL->value,
        ];

        $pendingSubmissions = $this->scopedWorkflowRecords(
            [StudentStatusService::WORKFLOW_RECOMMENDED],
            $allWithdrawalStatuses,
        )->limit(25)->get();

        $pendingDecisions = $this->scopedWorkflowRecords(
            [StudentStatusService::WORKFLOW_PENDING_SENATE],
            $allWithdrawalStatuses,
        )->limit(25)->get();

        $reinstatementRequests = $this->scopedWorkflowRecords(
            [
                StudentStatusService::REINSTATEMENT_REQUESTED,
                StudentStatusService::REINSTATEMENT_DEPARTMENT_APPROVED,
                StudentStatusService::REINSTATEMENT_FACULTY_APPROVED,
            ],
            [StudentStatus::REINSTATED->value],
        )->limit(25)->get();
        $originalWithdrawals = app(StudentStatusService::class)->getCurrentStatuses($reinstatementRequests->pluck('user_id'));
        $reinstatementRequests->each(function (StudentStatusRecord $request) use ($originalWithdrawals) {
            $request->setRelation('originalWithdrawal', $originalWithdrawals->get($request->user_id));
        });

        $canRecordSenateApprovedWithdrawal = $selectedStudent
            ? Gate::allows('student-status.record-senate-approved-withdrawal', $selectedStudent)
            : false;

        $sessions = \Illuminate\Support\Facades\Cache::remember('student_status_sessions_list', 120, function () {
            $statusSessions = StudentStatusRecord::query()->whereNotNull('academic_session')->pluck('academic_session');
            $detailSessions = AcademicDetail::query()->whereNotNull('acad_session')->pluck('acad_session');
            $regSessions = RegisteredCourse::query()->whereNotNull('academic_session')->pluck('academic_session');
            $gpaSessions = ResultGpaRecord::query()->whereNotNull('academic_session')->pluck('academic_session');
            $progSessions = AcademicProgressionRecord::query()->whereNotNull('academic_session')->pluck('academic_session');

            return $statusSessions
                ->concat($detailSessions)
                ->concat($regSessions)
                ->concat($gpaSessions)
                ->concat($progSessions)
                ->filter()
                ->unique()
                ->sortDesc()
                ->values();
        });

        $departments = \Illuminate\Support\Facades\Cache::remember('student_status_departments_list', 300, function () {
            return Department::query()->orderBy('name')->get(['id', 'name']);
        });

        return view('livewire.student.student-status-management', compact(
            'students', 'selectedStudent', 'currentStatus', 'history', 'auditEntries', 'registrationHistory',
            'progression', 'dueForWithdrawalReview', 'pendingSubmissions', 'pendingDecisions', 'reinstatementRequests', 'sessions', 'departments',
            'canRecordSenateApprovedWithdrawal',
        ))->layout('layouts.app');
    }
}
