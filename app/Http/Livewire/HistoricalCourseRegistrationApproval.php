<?php

namespace App\Http\Livewire;

use App\Models\AcademicDetail;
use App\Models\DepartmentCourse;
use App\Services\HistoricalCourseRegistrationService;
use App\Models\Result;
use App\Models\RegisteredCourse;
use App\Models\CourseAllocation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Attributes\Locked;
use Jantinnerezo\LivewireAlert\LivewireAlert;

class HistoricalCourseRegistrationApproval extends Component
{
    use LivewireAlert;

    public string $matricSearch = '';
    #[Locked]
    public ?int $studentId = null;
    public string $academicSession = '';
    public string $courseSearch = '';
    public ?int $departmentCourseId = null;
    public string $courseCode = '';
    public string $courseTitle = '';
    public string $units = '';
    public string $semester = '';
    public string $level = '';
    public string $reason = '';
    public bool $verified = false;

    public function findStudent(): void
    {
        $this->validate(['matricSearch' => ['required', 'string', 'max:100']]);
        $student = AcademicDetail::query()->with(['user', 'department'])
            ->whereRaw('LOWER(matric_no) = ?', [mb_strtolower(trim($this->matricSearch))])
            ->first();
        if (!$student || !$student->user?->isUndergraduate()) {
            $this->studentId = null;
            $this->addError('matricSearch', 'No undergraduate student was found with that matric number.');
            return;
        }
        $this->authorizeDepartment($student->department_id);
        $this->studentId = (int) $student->id;
        $this->reset(['departmentCourseId', 'courseSearch', 'courseCode', 'courseTitle', 'units', 'semester', 'level']);
    }

    public function updatedDepartmentCourseId(): void
    {
        $student = $this->selectedStudent();
        $offering = $this->availableOfferings($student)->firstWhere('id', (int) $this->departmentCourseId);
        if (!$offering) {
            $this->reset(['courseCode', 'courseTitle', 'units', 'semester']);
            return;
        }
        $offering->loadMissing('studentCourse');
        $this->courseCode = (string) $offering->studentCourse->code;
        $this->courseTitle = (string) $offering->studentCourse->title;
        $this->units = (string) $offering->units;
        $this->semester = (string) $offering->studentCourse->semester;
    }

    public function updatedCourseSearch(): void
    {
        $this->reset(['departmentCourseId', 'courseCode', 'courseTitle', 'units', 'semester']);
    }

    public function approve(HistoricalCourseRegistrationService $service): void
    {
        $student = $this->selectedStudent();
        abort_unless($student, 404);
        $validated = $this->validate([
            'academicSession' => ['required', 'string', 'max:50', Rule::in($this->availableSessions())],
            'departmentCourseId' => ['required', 'integer'],
            'courseCode' => ['required', 'string', 'max:50'],
            'courseTitle' => ['required', 'string', 'max:255'],
            'units' => ['required', 'integer', 'min:1', 'max:100'],
            'semester' => ['required', 'string', 'max:30'],
            'level' => ['required', 'integer', 'exists:student_levels,id'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'verified' => ['accepted'],
        ]);

        $offering = $this->availableOfferings($student)->firstWhere('id', (int) $validated['departmentCourseId']);
        if (!$offering) {
            $this->addError('departmentCourseId', 'Choose an offering from the selected student’s department.');
            return;
        }

        try {
            $registration = $service->approve(Auth::user(), $student, $offering, $validated['academicSession'], [
                'code' => trim($validated['courseCode']),
                'title' => trim($validated['courseTitle']),
                'units' => (int) $validated['units'],
                'semester' => trim($validated['semester']),
                'level' => (int) $validated['level'],
            ], $validated['reason']);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());
            return;
        }

        $this->alert('success', "Historical registration approved and recorded. Registration #{$registration->id} is now available for result entry and appears in course history.");
        $this->reset(['academicSession', 'courseSearch', 'departmentCourseId', 'courseCode', 'courseTitle', 'units', 'semester', 'reason', 'verified']);
    }

    private function selectedStudent(): ?AcademicDetail
    {
        return $this->studentId ? AcademicDetail::query()->with(['user', 'department'])->find($this->studentId) : null;
    }

    private function availableOfferings(?AcademicDetail $student)
    {
        $term = trim($this->courseSearch);
        return DepartmentCourse::query()
            ->with(['studentCourse', 'department'])
            ->whereHas('studentCourse', fn ($query) => $query
                ->when(mb_strlen($term) >= 2, fn ($filtered) => $filtered->where('code', 'like', "%{$term}%")
                    ->orWhere('title', 'like', "%{$term}%"))
                ->when(mb_strlen($term) < 2, fn ($filtered) => $filtered->whereRaw('1 = 0')))
            ->orderBy('id')
            ->limit(30)
            ->get();
    }

    private function availableSessions(): array
    {
        return collect([
            ...RegisteredCourse::query()->whereNotNull('academic_session')->distinct()->orderByDesc('academic_session')->pluck('academic_session')->all(),
            ...Result::withTrashed()->whereNotNull('academic_session')->distinct()->orderByDesc('academic_session')->pluck('academic_session')->all(),
            ...CourseAllocation::query()->whereNotNull('academic_session')->distinct()->orderByDesc('academic_session')->pluck('academic_session')->all(),
            (string) config('remita.settings.academic_session', ''),
        ])->map(fn ($session) => trim((string) $session))
            ->filter(fn ($session) => $session !== '')
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    private function authorizeDepartment(?int $departmentId): void
    {
        $authorized = Auth::user()->capabilities()
            ->where('capability', HistoricalCourseRegistrationService::CAPABILITY)
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('department_id')->orWhere('department_id', $departmentId))
            ->exists();
        abort_unless($authorized, 403);
    }

    public function render()
    {
        $student = $this->selectedStudent();
        if ($student) {
            $this->authorizeDepartment($student->department_id);
        }

        $levelService = app(\App\Services\AcademicLevelService::class);
        $levels = $levelService->undergraduateLevels()->map(fn ($level) => [
            'id' => $level->id,
            'label' => $levelService->displayLabel($level, $student?->programme_id),
        ]);

        return view('livewire.historical-course-registration-approval', [
            'student' => $student,
            'offerings' => $this->availableOfferings($student),
            'sessions' => $this->availableSessions(),
            'levels' => $levels,
        ])->layout('layouts.app');
    }
}
