<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Coordinator;
use App\Models\CourseRegistrationLevelCorrection;
use App\Models\RegisteredCourse;
use App\Models\Result;
use App\Models\StudentCourse;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class CourseRegistrationLevelCorrectionService
{
    /**
     * @return array{
     *   token: string,
     *   course: array{id: int, code: string, title: string, level_id: int},
     *   registration_count: int,
     *   result_count: int,
     *   rows: array<int, array<string, mixed>>,
     *   blockers: array<int, string>
     * }
     */
    public function preview(string $courseCode, ?string $academicSession = null): array
    {
        $course = StudentCourse::query()
            ->where('code', strtoupper(trim($courseCode)))
            ->first();

        if (!$course) {
            throw new DomainException('No course exists with that exact course code.');
        }

        if (!$course->student_level_id) {
            throw new DomainException('The course does not have a verified live level.');
        }

        $registrations = $this->matchingRegistrations(
            $course,
            $academicSession,
        )->get();

        return $this->buildPreview($course, $academicSession, $registrations);
    }

    /**
     * @return array{registrations: int, results: int, audit_id: int}
     */
    public function correct(
        string $courseCode,
        ?string $academicSession,
        string $reason,
        string $expectedToken,
        User $administrator,
    ): array {
        if ($administrator->role !== 'admin') {
            throw new DomainException('Only an administrator can correct registration levels.');
        }

        $reason = trim($reason);
        if (mb_strlen($reason) < 10) {
            throw new DomainException('Provide a correction reason of at least 10 characters.');
        }

        return DB::transaction(function () use ($courseCode, $academicSession, $reason, $expectedToken, $administrator): array {
            $preview = $this->lockedPreview($courseCode, $academicSession);

            if (!hash_equals($preview['token'], $expectedToken)) {
                throw new DomainException('The affected records changed after preview. Preview the correction again.');
            }

            if ($preview['blockers'] !== []) {
                throw new DomainException('The correction is blocked. Review the warnings and do not proceed.');
            }

            if ($preview['registration_count'] === 0) {
                throw new DomainException('No mismatched registrations remain to correct.');
            }

            $registrationChanges = [];
            $resultChanges = [];

            foreach ($preview['registrations'] as $registration) {
                $correctLevelId = (int) $preview['course']['level_id'];
                $registrationChanges[] = [
                    'id' => $registration->id,
                    'student_level_id_before' => $registration->student_level_id,
                    'student_level_id_after' => $correctLevelId,
                    'level_snapshot_before' => $registration->level_snapshot,
                    'level_snapshot_after' => $correctLevelId,
                ];

                $registration->forceFill([
                    'student_level_id' => $correctLevelId,
                    'level_snapshot' => $correctLevelId,
                ])->save();

                $result = Result::withTrashed()
                    ->where('registered_course_id', $registration->id)
                    ->first();

                if ($result) {
                    $targetCoordinatorId = $this->targetCoordinatorId(
                        $registration,
                        $correctLevelId,
                    );

                    $resultChanges[] = [
                        'id' => $result->id,
                        'level_snapshot_before' => $result->level_snapshot,
                        'level_snapshot_after' => $correctLevelId,
                        'coordinator_id_before' => $result->coordinator_id,
                        'coordinator_id_after' => $targetCoordinatorId,
                    ];

                    $result->forceFill([
                        'level_snapshot' => $correctLevelId,
                        'coordinator_id' => $targetCoordinatorId,
                    ])->save();
                }
            }

            $fromLevelIds = collect($registrationChanges)
                ->pluck('level_snapshot_before')
                ->merge(collect($registrationChanges)->pluck('student_level_id_before'))
                ->merge(collect($resultChanges)->pluck('level_snapshot_before'))
                ->filter()
                ->unique()
                ->values();

            if ($fromLevelIds->count() !== 1) {
                throw new DomainException('This correction contains multiple original levels. Split the scope and preview again.');
            }

            $audit = CourseRegistrationLevelCorrection::query()->create([
                'student_course_id' => $preview['course']['id'],
                'course_code' => $preview['course']['code'],
                'academic_session' => $academicSession,
                'from_level_id' => (int) $fromLevelIds->first(),
                'to_level_id' => (int) $preview['course']['level_id'],
                'registration_count' => count($registrationChanges),
                'result_count' => count($resultChanges),
                'reason' => $reason,
                'registration_changes' => $registrationChanges,
                'result_changes' => $resultChanges,
                'corrected_by' => $administrator->id,
                'corrected_at' => now(),
            ]);

            return [
                'registrations' => count($registrationChanges),
                'results' => count($resultChanges),
                'audit_id' => (int) $audit->id,
            ];
        });
    }

    private function matchingRegistrations(
        StudentCourse $course,
        ?string $academicSession = null,
    ): Builder {
        $correctLevelId = (int) $course->student_level_id;

        return RegisteredCourse::query()
            ->with([
                'academicDetail.department',
                'departmentCourse.studentCourse',
                'result' => fn ($query) => $query->withTrashed(),
            ])
            ->whereHas('departmentCourse', fn (Builder $query) => $query
                ->where('student_course_id', $course->id))
            ->when(
                filled($academicSession),
                fn (Builder $query) => $query->where('academic_session', $academicSession),
            )
            ->where(function (Builder $query) use ($correctLevelId): void {
                $query->where('student_level_id', '!=', $correctLevelId)
                    ->orWhereNull('student_level_id')
                    ->orWhere('level_snapshot', '!=', $correctLevelId)
                    ->orWhereNull('level_snapshot')
                    ->orWhereHas('result', fn (Builder $resultQuery) => $resultQuery
                        ->withTrashed()
                        ->where(fn (Builder $levelQuery) => $levelQuery
                            ->where('level_snapshot', '!=', $correctLevelId)
                            ->orWhereNull('level_snapshot')));
            })
            ->orderBy('academic_session')
            ->orderBy('id');
    }

    /**
     * @return array{
     *   token: string,
     *   course: array{id: int, code: string, title: string, level_id: int},
     *   registration_count: int,
     *   result_count: int,
     *   rows: array<int, array<string, mixed>>,
     *   blockers: array<int, string>,
     *   registrations: Collection<int, RegisteredCourse>
     * }
     */
    private function lockedPreview(string $courseCode, ?string $academicSession): array
    {
        $course = StudentCourse::query()
            ->where('code', strtoupper(trim($courseCode)))
            ->lockForUpdate()
            ->first();

        if (!$course || !$course->student_level_id) {
            throw new DomainException('The course or its verified live level no longer exists.');
        }

        $registrations = $this->matchingRegistrations($course, $academicSession)
            ->lockForUpdate()
            ->get();

        $preview = $this->buildPreview($course, $academicSession, $registrations);
        $preview['registrations'] = $registrations;

        return $preview;
    }

    /**
     * @param Collection<int, RegisteredCourse> $registrations
     * @return array{
     *   token: string,
     *   course: array{id: int, code: string, title: string, level_id: int},
     *   registration_count: int,
     *   result_count: int,
     *   rows: array<int, array<string, mixed>>,
     *   blockers: array<int, string>
     * }
     */
    private function buildPreview(
        StudentCourse $course,
        ?string $academicSession,
        Collection $registrations,
    ): array {
        $rows = $registrations
            ->map(fn (RegisteredCourse $registration): array => $this->previewRow($registration, (int) $course->student_level_id))
            ->all();
        $resultCount = Result::withTrashed()
            ->whereIn('registered_course_id', $registrations->pluck('id'))
            ->count();

        return [
            'token' => hash('sha256', implode('|', [
                $course->id,
                $academicSession ?? '',
                ...$registrations->map(fn (RegisteredCourse $registration): string => implode(':', [
                    $registration->id,
                    $registration->student_level_id,
                    $registration->level_snapshot,
                    $registration->result?->id,
                    $registration->result?->level_snapshot,
                    $registration->result?->status,
                    $registration->result?->coordinator_id,
                ])),
            ])),
            'course' => [
                'id' => (int) $course->id,
                'code' => $course->code,
                'title' => $course->title,
                'level_id' => (int) $course->student_level_id,
            ],
            'registration_count' => $registrations->count(),
            'result_count' => $resultCount,
            'rows' => $rows,
            'blockers' => collect($rows)
                ->flatMap(fn (array $row): array => $row['blockers'])
                ->unique()
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function previewRow(RegisteredCourse $registration, int $correctLevelId): array
    {
        $result = $registration->result;
        $blockers = [];
        $targetCoordinatorId = $result
            ? $this->targetCoordinatorId($registration, $correctLevelId)
            : null;

        if (
            !$registration->student_level_id
            && !$registration->level_snapshot
            && !$result?->level_snapshot
        ) {
            $blockers[] = "Registration {$registration->id} has no original level value to preserve in the audit.";
        }

        if ($result?->trashed()) {
            $blockers[] = "Registration {$registration->id} has a deleted result and must be reviewed manually.";
        } elseif ($result && (
            $result->status === 'released'
            || $result->status === 'exam_officer_approved'
            || $result->coordinator_approved_at
            || $result->exam_officer_approved_at
        )) {
            $blockers[] = "Registration {$registration->id} has an approved or released result and cannot be corrected here.";
        } elseif ($result && !$targetCoordinatorId) {
            $blockers[] = "Registration {$registration->id} has no exact {$this->levelLabel($correctLevelId)}-level coordinator for the student's admission cohort.";
        }

        return [
            'registration_id' => $registration->id,
            'academic_session' => $registration->academic_session,
            'matric_no' => $registration->academicDetail?->matric_no ?? 'N/A',
            'department' => $registration->academicDetail?->department?->name ?? 'N/A',
            'registration_level_id' => $registration->student_level_id,
            'registration_snapshot_level_id' => $registration->level_snapshot,
            'result_id' => $result?->id,
            'result_status' => $result?->status,
            'result_level_id' => $result?->level_snapshot,
            'coordinator_id_before' => $result?->coordinator_id,
            'coordinator_id_after' => $targetCoordinatorId,
            'blockers' => $blockers,
        ];
    }

    private function targetCoordinatorId(RegisteredCourse $registration, int $levelId): ?int
    {
        $academicDetail = $registration->academicDetail;
        $admissionSession = $academicDetail?->admission_session;

        if (!$academicDetail || !$admissionSession) {
            return null;
        }

        $coordinator = Coordinator::query()
            ->where('student_level_id', $levelId)
            ->where('academic_session', $admissionSession)
            ->where(function (Builder $query) use ($academicDetail): void {
                $query->where(fn (Builder $courseQuery) => $courseQuery
                    ->whereNotNull('course_id')
                    ->where('course_id', $academicDetail->course_id))
                    ->orWhere(fn (Builder $departmentQuery) => $departmentQuery
                        ->whereNull('course_id')
                        ->where('department_id', $academicDetail->department_id));
            })
            ->orderByRaw('CASE WHEN course_id = ? THEN 0 ELSE 1 END', [$academicDetail->course_id])
            ->first();

        return $coordinator?->id;
    }

    private function levelLabel(int $levelId): string
    {
        return (string) DB::table('student_levels')->where('id', $levelId)->value('level');
    }
}
