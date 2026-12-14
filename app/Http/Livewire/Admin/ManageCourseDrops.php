<?php

namespace App\Http\Livewire\Admin;

use App\Models\CourseDropAudit;
use App\Models\Department;
use App\Models\Programme;
use App\Models\RegisteredCourse;
use App\Models\Result;
use App\Models\StudentLevel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Jantinnerezo\LivewireAlert\LivewireAlert;

class ManageCourseDrops extends Component
{
    use LivewireAlert;

    public string $academicSession = '';
    public string $courseCodes = '';
    public ?int $departmentId = null;
    public ?int $programmeId = null;
    public ?int $studentLevelId = null;
    public string $note = '';
    public string $confirmationText = '';

    public int $previewMatchedCount = 0;
    public int $previewResultCount = 0;
    public int $lastDroppedCount = 0;
    public int $lastDroppedResultCount = 0;
    public bool $confirmResultDeletion = false;
    public array $previewRows = [];

    public function mount(): void
    {
        $this->academicSession = (string) config('remita.settings.academic_session', '');
    }

    public function updated(string $property): void
    {
        if (in_array($property, [
            'academicSession',
            'courseCodes',
            'departmentId',
            'programmeId',
            'studentLevelId',
        ], true)) {
            $this->confirmResultDeletion = false;
        }
    }

    public function previewDrop(): void
    {
        $validated = $this->validate($this->rules());
        $codes = $this->parseCourseCodes($validated['courseCodes']);

        if ($codes === []) {
            $this->addError('courseCodes', 'Enter at least one valid course code.');
            return;
        }

        $matchingQuery = $this->buildMatchingQuery($validated, $codes);
        $matchedIds = (clone $matchingQuery)->pluck('registered_courses.id');
        $matchedCount = $matchedIds->count();
        $this->previewMatchedCount = $matchedCount;
        $this->previewResultCount = Result::withTrashed()
            ->whereIn('registered_course_id', $matchedIds)
            ->count();
        $this->confirmResultDeletion = false;
        $this->previewRows = $this->getPreviewRows($validated, $codes);

        $this->createAudit(
            actionType: 'preview',
            courseCodes: $codes,
            matchedCount: $matchedCount,
            droppedCount: 0,
            validated: $validated,
            resultsAffectedCount: $this->previewResultCount
        );

        $this->alert('info', "Preview complete: {$matchedCount} registration(s) match your filters.");
    }

    public function executeDrop(): void
    {
        $validated = $this->validate(array_merge($this->rules(), [
            'confirmationText' => ['required', 'in:DROP'],
        ]));

        $codes = $this->parseCourseCodes($validated['courseCodes']);
        if ($codes === []) {
            $this->addError('courseCodes', 'Enter at least one valid course code.');
            return;
        }

        $dropOutcome = DB::transaction(function () use ($validated, $codes): array {
            $query = $this->buildMatchingQuery($validated, $codes);
            $courseIds = (clone $query)->pluck('registered_courses.id');
            $matchedCount = $courseIds->count();
            $linkedResultCount = Result::withTrashed()
                ->whereIn('registered_course_id', $courseIds)
                ->count();

            if ($linkedResultCount > 0 && !$this->confirmResultDeletion) {
                $this->createAudit(
                    actionType: 'preview',
                    courseCodes: $codes,
                    matchedCount: $matchedCount,
                    droppedCount: 0,
                    validated: $validated,
                    resultsAffectedCount: $linkedResultCount
                );

                return [
                    'blocked' => true,
                    'matched' => $matchedCount,
                    'dropped' => 0,
                    'results' => $linkedResultCount,
                ];
            }

            if ($matchedCount === 0) {
                $this->createAudit(
                    actionType: 'execute',
                    courseCodes: $codes,
                    matchedCount: 0,
                    droppedCount: 0,
                    validated: $validated
                );

                return ['blocked' => false, 'matched' => 0, 'dropped' => 0, 'results' => 0];
            }

            $deleted = RegisteredCourse::query()->whereIn('id', $courseIds)->delete();

            $this->createAudit(
                actionType: 'execute',
                courseCodes: $codes,
                matchedCount: $matchedCount,
                droppedCount: $deleted,
                validated: $validated,
                resultsAffectedCount: $linkedResultCount
            );

            return [
                'blocked' => false,
                'matched' => $matchedCount,
                'dropped' => $deleted,
                'results' => $linkedResultCount,
            ];
        });

        if ($dropOutcome['blocked']) {
            $this->previewMatchedCount = $dropOutcome['matched'];
            $this->previewResultCount = $dropOutcome['results'];
            $this->previewRows = $this->getPreviewRows($validated, $codes);
            $this->alert('warning', "{$dropOutcome['results']} linked result(s) would also be deleted. Review the warning and confirm before continuing.");
            return;
        }

        $this->lastDroppedCount = $dropOutcome['dropped'];
        $this->lastDroppedResultCount = $dropOutcome['results'];
        $this->previewMatchedCount = 0;
        $this->previewResultCount = 0;
        $this->confirmResultDeletion = false;
        $this->confirmationText = '';
        $this->previewRows = [];

        $this->alert('success', "Course drop completed. {$dropOutcome['dropped']} registration(s) removed; {$dropOutcome['results']} linked result(s) affected.");
    }

    private function rules(): array
    {
        return [
            'academicSession' => ['required', 'string', 'max:50'],
            'courseCodes' => ['required', 'string', 'max:1000'],
            'departmentId' => ['nullable', 'integer', 'exists:departments,id'],
            'programmeId' => ['nullable', 'integer', 'exists:programmes,id'],
            'studentLevelId' => ['nullable', 'integer', 'exists:student_levels,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    private function parseCourseCodes(string $rawCodes): array
    {
        $codes = collect(explode(',', $rawCodes))
            ->map(static fn(string $code): string => strtoupper(trim($code)))
            ->filter(static fn(string $code): bool => $code !== '')
            ->unique()
            ->values()
            ->all();

        return $codes;
    }

    private function buildMatchingQuery(array $validated, array $codes)
    {
        $query = RegisteredCourse::query()
            ->join('department_courses', 'registered_courses.department_course_id', '=', 'department_courses.id')
            ->join('student_courses', 'department_courses.student_course_id', '=', 'student_courses.id')
            ->join('academic_details', 'registered_courses.academic_detail_id', '=', 'academic_details.id')
            ->where('registered_courses.academic_session', $validated['academicSession'])
            ->whereIn('student_courses.code', $codes)
            ->select('registered_courses.id');

        if (!empty($validated['departmentId'])) {
            $query->where('academic_details.department_id', (int) $validated['departmentId']);
        }

        if (!empty($validated['programmeId'])) {
            $query->where('academic_details.programme_id', (int) $validated['programmeId']);
        }

        if (!empty($validated['studentLevelId'])) {
            $query->where('academic_details.student_level_id', (int) $validated['studentLevelId']);
        }

        return $query;
    }

    private function getPreviewRows(array $validated, array $codes): array
    {
        $rows = RegisteredCourse::query()
            ->join('department_courses', 'registered_courses.department_course_id', '=', 'department_courses.id')
            ->join('student_courses', 'department_courses.student_course_id', '=', 'student_courses.id')
            ->join('academic_details', 'registered_courses.academic_detail_id', '=', 'academic_details.id')
            ->join('users', 'academic_details.user_id', '=', 'users.id')
            ->leftJoin('departments', 'academic_details.department_id', '=', 'departments.id')
            ->where('registered_courses.academic_session', $validated['academicSession'])
            ->whereIn('student_courses.code', $codes)
            ->when(
                !empty($validated['departmentId']),
                fn($query) => $query->where('academic_details.department_id', (int) $validated['departmentId'])
            )
            ->when(
                !empty($validated['programmeId']),
                fn($query) => $query->where('academic_details.programme_id', (int) $validated['programmeId'])
            )
            ->when(
                !empty($validated['studentLevelId']),
                fn($query) => $query->where('academic_details.student_level_id', (int) $validated['studentLevelId'])
            )
            ->orderBy('users.surname')
            ->orderBy('users.firstname')
            ->limit(12)
            ->get([
                'registered_courses.id',
                'student_courses.code as course_code',
                'student_courses.title as course_title',
                'academic_details.matric_no',
                'departments.name as department_name',
                'users.surname',
                'users.firstname',
                'users.m_name',
            ])
            ->map(static function ($row): array {
                return [
                    'id' => $row->id,
                    'course_code' => $row->course_code,
                    'course_title' => $row->course_title,
                    'matric_no' => $row->matric_no,
                    'department_name' => $row->department_name,
                    'student_name' => trim(implode(' ', array_filter([
                        $row->surname,
                        $row->firstname,
                        $row->m_name,
                    ]))),
                ];
            })
            ->all();

        $resultsByRegistration = Result::withTrashed()
            ->whereIn('registered_course_id', collect($rows)->pluck('id'))
            ->get(['registered_course_id', 'status'])
            ->groupBy('registered_course_id');

        return collect($rows)
            ->map(static function (array $row) use ($resultsByRegistration): array {
                $results = $resultsByRegistration->get($row['id'], collect());
                $row['linked_results_count'] = $results->count();
                $row['linked_result_statuses'] = $results->pluck('status')->filter()->unique()->values()->all();
                return $row;
            })
            ->all();
    }

    private function createAudit(
        string $actionType,
        array $courseCodes,
        int $matchedCount,
        int $droppedCount,
        array $validated,
        int $resultsAffectedCount = 0
    ): void
    {
        CourseDropAudit::query()->create([
            'admin_user_id' => Auth::id(),
            'academic_session' => $validated['academicSession'],
            'course_codes' => $courseCodes,
            'filters' => [
                'department_id' => $validated['departmentId'] ?? null,
                'programme_id' => $validated['programmeId'] ?? null,
                'student_level_id' => $validated['studentLevelId'] ?? null,
            ],
            'matched_count' => $matchedCount,
            'dropped_count' => $droppedCount,
            'action_type' => $actionType,
            'note' => trim(implode(' ', array_filter([
                trim((string) ($validated['note'] ?? '')),
                $resultsAffectedCount > 0 ? "Linked results affected: {$resultsAffectedCount}." : '',
            ]))) ?: null,
        ]);
    }

    public function render()
    {
        return view('livewire.admin.manage-course-drops', [
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'programmes' => Programme::query()->orderBy('name')->get(['id', 'name']),
            'levels' => StudentLevel::query()->orderBy('level')->get(['id', 'level']),
            'audits' => CourseDropAudit::query()
                ->with('adminUser:id,firstname,surname')
                ->latest()
                ->limit(20)
                ->get(),
        ]);
    }
}
