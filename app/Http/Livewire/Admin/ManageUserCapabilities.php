<?php

declare(strict_types=1);

namespace App\Http\Livewire\Admin;

use App\Models\Department;
use App\Models\HodUser;
use App\Models\User;
use App\Models\UserCapability;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use Livewire\WithPagination;

class ManageUserCapabilities extends Component
{
    use WithPagination;
    use LivewireAlert;

    // Form inputs for new capability assignment
    public string $selectedUserId = '';
    public string $capability = 'exam_officer';
    public ?int $departmentId = null;
    public string $reason = '';
    public string $staffSearch = '';

    // Filters for capabilities table
    public string $filterCapability = '';
    public string $filterDepartment = '';
    public string $filterStatus = '';
    public string $searchQuery = '';

    // Modal state
    public bool $showAssignModal = false;

    protected $paginationTheme = 'tailwind';

    private const CAPABILITY_OPTIONS = [
        'exam_officer' => ['label' => 'Exam Officer', 'description' => 'Vet and approve department results'],
        'lecturer' => ['label' => 'Lecturer', 'description' => 'Enter results and manage assigned courses'],
        'hod' => ['label' => 'HOD (Head of Dept)', 'description' => 'Head of Department and endorse results'],
        'cit' => ['label' => 'CIT Officer', 'description' => 'IT operations and administrative roles'],
        'coordinator' => ['label' => 'Coordinator', 'description' => 'Review assigned course cohorts'],
        'idcard_officer' => ['label' => 'ID Card Officer', 'description' => 'Process student ID cards'],
        'student_status.view' => ['label' => 'View Student Status', 'description' => 'View status for the selected department or institution'],
        'student_status.audit.view' => ['label' => 'View Student Status Audit', 'description' => 'View the institution-wide immutable status audit trail'],
        'student_status.recommend' => ['label' => 'Recommend Withdrawal', 'description' => 'Recommend an academic withdrawal'],
        'student_status.submit_to_senate' => ['label' => 'Submit Withdrawal to Senate', 'description' => 'Submit a withdrawal recommendation for Senate decision'],
        'student_status.senate_decide' => ['label' => 'Decide Senate Withdrawal', 'description' => 'Approve or reject a Senate withdrawal decision'],
        'student_status.record_senate_approved_withdrawal' => ['label' => 'Record Full Senate-Approved Withdrawal', 'description' => 'Create, submit, and record a Senate-approved withdrawal in one audited action; requires the actual Senate reference and decision date'],
        'student_status.reinstate_on_behalf_of_senate' => ['label' => 'Record Senate-Delegated Reinstatement', 'description' => 'Reinstate an individual undergraduate student on Senate’s behalf, including ineligible withdrawals; requires Senate reference, decision date, and reason'],
        'student_status.process_voluntary' => ['label' => 'Process Voluntary Withdrawal', 'description' => 'Process a student-requested voluntary withdrawal'],
        'student_status.process_medical' => ['label' => 'Process Medical Withdrawal', 'description' => 'Process a medical withdrawal'],
        'student_status.process_deferment' => ['label' => 'Process Student Deferment', 'description' => 'Record an authorized undergraduate deferment and block academic activity during its effective period'],
        'disciplinary_actions.manage' => ['label' => 'Manage Disciplinary Actions', 'description' => 'Apply and resolve Senate-approved disciplinary sanctions for undergraduate students'],
        'senate_grade_correction' => ['label' => 'Senate Grade Correction', 'description' => 'Apply individually verified Senate-authorized corrections to released undergraduate results in the assigned department'],
        'senate_bulk_grade_correction' => ['label' => 'Senate Bulk Grade Correction', 'description' => 'Apply a verified Senate mark adjustment to a filtered undergraduate cohort, with per-result audit records'],
        'historical_course_registration.approve' => ['label' => 'Approve Historical Course Registration', 'description' => 'Authorize an evidence-backed undergraduate registration correction for a specific student and session'],
        'student_status.request_reinstatement' => ['label' => 'Request Reinstatement', 'description' => 'Submit a reinstatement request for a student'],
        'student_status.reinstatement.department_review' => ['label' => 'Review Reinstatement (Department)', 'description' => 'Complete the department reinstatement review'],
        'student_status.reinstatement.faculty_review' => ['label' => 'Review Reinstatement (Faculty)', 'description' => 'Complete the faculty reinstatement review'],
    ];

    protected function rules(): array
    {
        return [
            'selectedUserId' => 'required|exists:users,id',
            'capability'     => ['required', Rule::in(array_keys(self::CAPABILITY_OPTIONS))],
            'departmentId'   => [
                'nullable',
                'exists:departments,id',
                Rule::prohibitedIf($this->capability === 'student_status.audit.view'),
            ],
            'reason'         => 'nullable|string|max:500',
        ];
    }

    protected $messages = [
        'selectedUserId.required' => 'Please select a staff member / lecturer.',
        'selectedUserId.exists'   => 'The selected user is invalid.',
        'capability.required'     => 'Please choose a capability role.',
        'capability.in'           => 'Invalid capability selected.',
    ];

    public function updatingSearchQuery(): void
    {
        $this->resetPage();
    }

    public function updatingFilterCapability(): void
    {
        $this->resetPage();
    }

    public function updatingFilterDepartment(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function selectStaff(string $userId): void
    {
        $this->selectedUserId = $userId;
        $this->resetValidation('selectedUserId');
    }

    public function clearSelectedStaff(): void
    {
        $this->selectedUserId = '';
    }

    public function getSelectedUserProperty(): ?User
    {
        if (empty($this->selectedUserId)) {
            return null;
        }

        return User::with(['capabilities.department', 'hodDetails.department'])->find($this->selectedUserId);
    }

    public function resetFilters(): void
    {
        $this->reset(['searchQuery', 'filterCapability', 'filterDepartment', 'filterStatus']);
        $this->resetPage();
    }

    public function openAssignModal(): void
    {
        $this->resetValidation();
        $this->reset(['selectedUserId', 'departmentId', 'reason', 'staffSearch']);
        $this->capability = 'exam_officer';
        $this->showAssignModal = true;
    }

    public function updatedCapability(string $capability): void
    {
        if ($capability === 'student_status.audit.view') {
            $this->departmentId = null;
        }
    }

    public function closeAssignModal(): void
    {
        $this->showAssignModal = false;
        $this->resetValidation();
    }

    public function assignCapability(): void
    {
        $this->validate();

        if (in_array($this->capability, ['senate_grade_correction', 'senate_bulk_grade_correction', 'historical_course_registration.approve', 'student_status.reinstate_on_behalf_of_senate', 'student_status.process_deferment'], true)) {
            $target = User::query()->findOrFail($this->selectedUserId);
            if (in_array(strtolower((string) $target->role), ['student', 'applicant', 'graduate'], true)) {
                $this->addError('selectedUserId', 'This capability can only be assigned to a staff account.');
                return;
            }
        }

        $existing = UserCapability::where('user_id', $this->selectedUserId)
            ->where('capability', $this->capability)
            ->where('department_id', $this->departmentId ?: null)
            ->first();

        if ($existing) {
            if ($existing->is_active) {
                $this->alert('warning', 'Duplicate Assignment', [
                    'position' => 'center',
                    'timer' => 3000,
                    'toast' => true,
                    'text' => 'This user already has this active capability in this department.',
                ]);
                return;
            }

            // Reactivate existing record
            $existing->update([
                'is_active' => true,
                'granted_at' => now(),
                'revoked_at' => null,
                'granted_by' => Auth::id(),
                'reason' => $this->reason ?: $existing->reason,
            ]);

            $this->alert('success', 'Capability Reactivated', [
                'position' => 'center',
                'timer' => 2500,
                'toast' => true,
                'text' => 'User capability successfully reactivated.',
            ]);
        } else {
            UserCapability::create([
                'user_id' => $this->selectedUserId,
                'capability' => $this->capability,
                'department_id' => $this->departmentId ?: null,
                'is_active' => true,
                'granted_at' => now(),
                'granted_by' => Auth::id(),
                'reason' => $this->reason ?: null,
            ]);

            $this->alert('success', 'Capability Granted', [
                'position' => 'center',
                'timer' => 2500,
                'toast' => true,
                'text' => 'Capability successfully assigned to user.',
            ]);
        }

        // Sync with hod_users table if HOD capability
        if ($this->capability === 'hod' && $this->departmentId) {
            HodUser::updateOrCreate(
                ['user_id' => $this->selectedUserId],
                ['department_id' => $this->departmentId]
            );
        }

        $this->closeAssignModal();
    }

    public function toggleStatus(int $capabilityId): void
    {
        $cap = UserCapability::findOrFail($capabilityId);
        $newStatus = !$cap->is_active;

        $cap->update([
            'is_active' => $newStatus,
            'revoked_at' => $newStatus ? null : now(),
        ]);

        if ($cap->capability === 'hod') {
            if ($newStatus && $cap->department_id) {
                HodUser::updateOrCreate(
                    ['user_id' => $cap->user_id],
                    ['department_id' => $cap->department_id]
                );
            } else {
                HodUser::where('user_id', $cap->user_id)->delete();
            }
        }

        $statusText = $newStatus ? 'activated' : 'deactivated';
        $this->alert('info', "Capability {$statusText}", [
            'position' => 'center',
            'timer' => 2000,
            'toast' => true,
        ]);
    }

    public function revokeCapability(int $capabilityId): void
    {
        $cap = UserCapability::findOrFail($capabilityId);
        
        if ($cap->capability === 'hod') {
            HodUser::where('user_id', $cap->user_id)->delete();
        }

        $cap->delete();

        $this->alert('success', 'Capability Revoked', [
            'position' => 'center',
            'timer' => 2000,
            'toast' => true,
            'text' => 'Capability record permanently removed.',
        ]);
    }

    public function render()
    {
        // Query eligible staff candidates only when assign modal is open
        $staffList = collect();
        if ($this->showAssignModal) {
            $staffQuery = User::query()
                ->with(['capabilities.department', 'hodDetails.department'])
                ->where(function ($query) {
                    $query->whereIn('role', [
                        'lecturer',
                        'hod',
                        'exam_officer',
                        'admin',
                        'coordinator',
                        'cit',
                        'idcard_officer',
                        'staff',
                    ])
                    ->orWhere(function ($sub) {
                        $sub->whereNotIn('role', ['student', 'applicant', 'graduate'])
                            ->whereNotNull('role');
                    })
                    ->orWhereHas('capabilities')
                    ->orWhereHas('hodDetails');
                });

            if (!empty(trim($this->staffSearch))) {
                $term = trim($this->staffSearch);
                $searchTerm = '%' . $term . '%';
                $staffQuery->where(function ($q) use ($searchTerm, $term) {
                    $q->where('firstname', 'like', $searchTerm)
                        ->orWhere('surname', 'like', $searchTerm)
                        ->orWhere('m_name', 'like', $searchTerm)
                        ->orWhere('email', 'like', $searchTerm)
                        ->orWhere('phone', 'like', $searchTerm)
                        ->orWhereRaw("CONCAT(firstname, ' ', surname) LIKE ?", [$searchTerm])
                        ->orWhereRaw("CONCAT(surname, ' ', firstname) LIKE ?", [$searchTerm])
                        ->orWhereRaw("CONCAT(surname, ' ', firstname, ' ', COALESCE(m_name, '')) LIKE ?", [$searchTerm]);
                });
            }

            $staffList = $staffQuery->orderBy('surname')->orderBy('firstname')->limit(100)->get();
        }

        // Query capabilities table with filters
        $capabilitiesQuery = UserCapability::with(['user', 'department', 'grantedBy'])
            ->latest('granted_at');

        if (!empty($this->searchQuery)) {
            $q = '%' . $this->searchQuery . '%';
            $capabilitiesQuery->whereHas('user', function ($uq) use ($q) {
                $uq->where('firstname', 'like', $q)
                    ->orWhere('surname', 'like', $q)
                    ->orWhere('email', 'like', $q)
                    ->orWhere('phone', 'like', $q);
            });
        }

        if (!empty($this->filterCapability)) {
            $capabilitiesQuery->where('capability', $this->filterCapability);
        }

        if (!empty($this->filterDepartment)) {
            $capabilitiesQuery->where('department_id', $this->filterDepartment);
        }

        if ($this->filterStatus !== '') {
            $capabilitiesQuery->where('is_active', (bool) $this->filterStatus);
        }

        $capabilities = $capabilitiesQuery->paginate(15);
        $departments = Department::orderBy('name')->get();

        // Single aggregate query replacing 4 individual COUNTs — saves 3 DB round-trips per render
        $counts = UserCapability::selectRaw(
            "SUM(CASE WHEN capability = 'hod'          AND is_active = 1 THEN 1 ELSE 0 END) as hod_count,
             SUM(CASE WHEN capability = 'exam_officer' AND is_active = 1 THEN 1 ELSE 0 END) as exam_officer_count,
             SUM(CASE WHEN capability = 'lecturer'     AND is_active = 1 THEN 1 ELSE 0 END) as lecturer_count,
             COUNT(*) as total"
        )->first();

        $activeHodCount          = (int) ($counts->hod_count ?? 0);
        $activeExamOfficersCount = (int) ($counts->exam_officer_count ?? 0);
        $activeLecturersCount    = (int) ($counts->lecturer_count ?? 0);
        $totalAssignmentsCount   = (int) ($counts->total ?? 0);

        return view('livewire.admin.manage-user-capabilities', [
            'capabilities' => $capabilities,
            'departments' => $departments,
            'staffList' => $staffList,
            'selectedUser' => $this->selectedUser,
            'activeHodCount' => $activeHodCount,
            'activeExamOfficersCount' => $activeExamOfficersCount,
            'activeLecturersCount' => $activeLecturersCount,
            'totalAssignmentsCount' => $totalAssignmentsCount,
            'capabilityOptions' => self::CAPABILITY_OPTIONS,
        ]);
    }
}
