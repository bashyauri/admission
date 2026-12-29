<?php

declare(strict_types=1);

namespace App\Http\Livewire\Admin;

use App\Models\CourseRegistrationLevelCorrection;
use App\Services\AcademicLevelService;
use App\Services\CourseRegistrationLevelCorrectionService;
use DomainException;
use App\Models\StudentLevel;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;

class CourseRegistrationLevelCorrections extends Component
{
    use LivewireAlert;

    public string $courseCode = '';
    public string $academicSession = '';
    public string $reason = '';
    public string $confirmationText = '';
    public string $previewToken = '';
    public array $previewRows = [];
    public array $previewBlockers = [];
    public ?array $previewCourse = null;
    public int $previewRegistrationCount = 0;
    public int $previewResultCount = 0;

    public function mount(): void
    {
        abort_unless(Auth::user()?->role === 'admin', 403);
    }

    public function updatedCourseCode(): void
    {
        $this->resetPreview();
    }

    public function updatedAcademicSession(): void
    {
        $this->resetPreview();
    }

    public function previewCorrection(
        CourseRegistrationLevelCorrectionService $service,
    ): void {
        $validated = $this->validate([
            'courseCode' => ['required', 'string', 'max:100'],
            'academicSession' => ['nullable', 'string', 'max:50'],
        ]);

        try {
            $preview = $service->preview(
                $validated['courseCode'],
                filled($validated['academicSession']) ? $validated['academicSession'] : null,
            );
        } catch (DomainException $exception) {
            $this->resetPreview();
            $this->addError('courseCode', $exception->getMessage());
            return;
        }

        $this->previewToken = $preview['token'];
        $this->previewCourse = $preview['course'];
        $this->previewRegistrationCount = $preview['registration_count'];
        $this->previewResultCount = $preview['result_count'];
        $this->previewRows = array_slice($preview['rows'], 0, 50);
        $this->previewBlockers = $preview['blockers'];

        if ($this->previewBlockers !== []) {
            $this->alert('warning', "Preview found {$this->previewRegistrationCount} registration(s), but the correction is blocked.", [
                'position' => 'top-end',
                'timer' => 4000,
                'toast' => true,
            ]);
            return;
        }

        $this->alert('info', "Preview complete: {$this->previewRegistrationCount} registration(s) need correction.", [
            'position' => 'top-end',
            'timer' => 3500,
            'toast' => true,
        ]);
    }

    public function correctLevels(
        CourseRegistrationLevelCorrectionService $service,
    ): void {
        $validated = $this->validate([
            'courseCode' => ['required', 'string', 'max:100'],
            'academicSession' => ['nullable', 'string', 'max:50'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'confirmationText' => ['required', 'in:CORRECT LEVEL'],
            'previewToken' => ['required', 'string'],
        ], [
            'confirmationText.in' => 'Type CORRECT LEVEL exactly to confirm.',
        ]);

        try {
            /** @var User $administrator */
            $administrator = Auth::user();
            $outcome = $service->correct(
                $validated['courseCode'],
                filled($validated['academicSession']) ? $validated['academicSession'] : null,
                $validated['reason'],
                $validated['previewToken'],
                $administrator,
            );
        } catch (DomainException $exception) {
            $this->addError('confirmationText', $exception->getMessage());
            return;
        }

        $this->confirmationText = '';
        $this->reason = '';
        $this->resetPreview();
        $this->alert(
            'success',
            "{$outcome['registrations']} registration(s) and {$outcome['results']} result snapshot(s) corrected.",
            ['position' => 'top-end', 'timer' => 5000, 'toast' => true],
        );
    }

    private function resetPreview(): void
    {
        $this->previewToken = '';
        $this->previewRows = [];
        $this->previewBlockers = [];
        $this->previewCourse = null;
        $this->previewRegistrationCount = 0;
        $this->previewResultCount = 0;
    }

    public function render(AcademicLevelService $academicLevelService): View
    {
        $levels = StudentLevel::query()->get(['id', 'level'])->keyBy('id');

        return view('livewire.admin.course-registration-level-corrections', [
            'audits' => CourseRegistrationLevelCorrection::query()
                ->with(['corrector:id,firstname,surname', 'fromLevel:id,level', 'toLevel:id,level'])
                ->latest('corrected_at')
                ->limit(20)
                ->get(),
            'levelLabel' => static fn (?int $levelId): string => $levelId
                ? $academicLevelService->displayLabel(
                    $levels->get($levelId),
                    null,
                )
                : 'N/A',
        ])->layout('layouts.app');
    }
}
