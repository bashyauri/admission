<?php

declare(strict_types=1);

namespace App\Http\Livewire\Admin;

use App\Models\DepartmentCourse;
use App\Models\DepartmentCourseSuccessorMapping;
use App\Services\AcademicSessionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use Livewire\WithPagination;

class ManageCourseSuccessors extends Component
{
    use LivewireAlert;
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $sourceDepartmentCourseId = '';
    public string $successorDepartmentCourseId = '';
    public string $effectiveSession = '';
    public string $remarks = '';

    public function mount(): void
    {
        abort_unless(Auth::user()?->canActAsAdmin(), 403);
        $this->effectiveSession = (new AcademicSessionService())->getAcademicSession(Auth::user());
    }

    public function saveMapping(): void
    {
        abort_unless(Auth::user()?->canActAsAdmin(), 403);

        $this->validate([
            'sourceDepartmentCourseId' => ['required', 'integer'],
            'successorDepartmentCourseId' => ['required', 'integer', 'different:sourceDepartmentCourseId'],
            'effectiveSession' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'remarks' => ['required', 'string', 'max:2000'],
        ], [
            'sourceDepartmentCourseId.required' => 'Choose the replaced course offering.',
            'successorDepartmentCourseId.required' => 'Choose its institutionally approved replacement offering.',
            'successorDepartmentCourseId.different' => 'The replacement must be a different course offering.',
            'effectiveSession.regex' => 'Enter the effective session in YYYY/YYYY format.',
            'remarks.required' => 'Record the institutional approval or equivalency reason.',
        ]);

        $source = DepartmentCourse::query()->with('studentCourse')
            ->whereKey((int) $this->sourceDepartmentCourseId)
            ->firstOrFail();
        $successor = DepartmentCourse::query()->with('studentCourse')
            ->whereKey((int) $this->successorDepartmentCourseId)
            ->firstOrFail();

        if (!$source->studentCourse || !$successor->studentCourse) {
            $this->addError('successorDepartmentCourseId', 'Both offerings must have a valid course in the catalog.');
            return;
        }

        DB::transaction(function () use ($source, $successor): void {
            DepartmentCourse::query()->whereKey($source->id)->lockForUpdate()->firstOrFail();
            DepartmentCourseSuccessorMapping::query()
                ->where('source_department_course_id', $source->id)
                ->where('effective_session', $this->effectiveSession)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            DepartmentCourseSuccessorMapping::create([
                'source_department_course_id' => $source->id,
                'successor_department_course_id' => $successor->id,
                'effective_session' => $this->effectiveSession,
                'approved_by' => Auth::id(),
                'remarks' => trim($this->remarks),
                'is_active' => true,
            ]);
        });

        $this->reset('sourceDepartmentCourseId', 'successorDepartmentCourseId', 'remarks');
        $this->alert('success', 'Institution-wide replacement saved. Eligible carry-over retakes will use it from the effective session.');
    }

    public function deactivateMapping(int $mappingId): void
    {
        abort_unless(Auth::user()?->canActAsAdmin(), 403);

        $mapping = DepartmentCourseSuccessorMapping::query()->findOrFail($mappingId);
        $mapping->update(['is_active' => false]);
        $this->alert('success', 'Course replacement deactivated.');
    }

    public function toggleRegistrationAvailability(int $departmentCourseId): void
    {
        abort_unless(Auth::user()?->canActAsAdmin(), 403);

        $offering = DepartmentCourse::query()->findOrFail($departmentCourseId);
        $offering->update(['is_registration_active' => ! $offering->is_registration_active]);

        $this->alert(
            'success',
            $offering->is_registration_active
                ? 'Offering reopened for new registrations.'
                : 'Offering retired from new registrations. Historical records are retained.'
        );
    }

    public function render()
    {
        abort_unless(Auth::user()?->canActAsAdmin(), 403);

        $offerings = DepartmentCourse::query()
            ->with(['studentCourse', 'department'])
            ->get()
            ->sortBy(fn (DepartmentCourse $offering) => strtoupper((string) $offering->studentCourse?->code)
                . ' ' . $offering->department?->name)
            ->values();

        $mappings = DepartmentCourseSuccessorMapping::query()
            ->with([
                'sourceDepartmentCourse.studentCourse',
                'sourceDepartmentCourse.department',
                'successorDepartmentCourse.studentCourse',
                'successorDepartmentCourse.department',
                'approver',
            ])
            ->latest('id')
            ->paginate(15);

        return view('livewire.admin.manage-course-successors', [
            'offerings' => $offerings,
            'mappings' => $mappings,
        ])->layout('layouts.app');
    }
}
