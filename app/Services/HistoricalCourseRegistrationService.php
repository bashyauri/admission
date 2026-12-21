<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AcademicDetail;
use App\Models\DepartmentCourse;
use App\Models\HistoricalCourseRegistrationApproval;
use App\Models\RegisteredCourse;
use App\Models\StudentLevel;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HistoricalCourseRegistrationService
{
    public const CAPABILITY = 'historical_course_registration.approve';

    public function approve(
        User $actor,
        AcademicDetail $student,
        DepartmentCourse $offering,
        string $session,
        array $snapshot,
        string $reason,
    ): RegisteredCourse {
        $student->loadMissing('user');
        $offering->loadMissing('studentCourse');

        if (trim($session) === '' || trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'An original session and documented approval reason are required.']);
        }
        foreach (['code', 'title', 'units', 'semester', 'level'] as $field) {
            if (!array_key_exists($field, $snapshot) || $snapshot[$field] === null || trim((string) $snapshot[$field]) === '') {
                throw ValidationException::withMessages(["snapshot.{$field}" => 'All verified historical course details are required.']);
            }
        }
        if ((int) $snapshot['units'] < 1 || (int) $snapshot['units'] > 100) {
            throw ValidationException::withMessages(['snapshot.units' => 'Credit units must be between 1 and 100.']);
        }

        if (!$student->user?->isUndergraduate()) {
            throw ValidationException::withMessages(['student' => 'This correction is currently available for undergraduate registrations only.']);
        }
        $this->authorizeActor($actor, (int) $student->department_id);

        if (!$offering->studentCourse) {
            throw ValidationException::withMessages(['departmentCourseId' => 'Choose a valid department course offering.']);
        }
        $level = StudentLevel::query()->find((int) $snapshot['level']);
        if (!$level || !in_array((string) $level->level, ['100', '200', '300', '400', '500'], true)) {
            throw ValidationException::withMessages(['level' => 'Choose a valid undergraduate level for the historical session.']);
        }
        return DB::transaction(function () use ($actor, $student, $offering, $session, $snapshot, $reason): RegisteredCourse {
            $existing = RegisteredCourse::query()
                ->where('academic_detail_id', $student->id)
                ->where('department_course_id', $offering->id)
                ->where('academic_session', $session)
                ->first();
            if ($existing) {
                throw ValidationException::withMessages(['departmentCourseId' => 'This course is already registered for that student and session.']);
            }

            $registration = RegisteredCourse::query()->create([
                'academic_detail_id' => $student->id,
                'department_course_id' => $offering->id,
                'student_level_id' => (int) $snapshot['level'],
                'units' => (string) $snapshot['units'],
                'academic_session' => $session,
                'course_code_snapshot' => $snapshot['code'],
                'course_title_snapshot' => $snapshot['title'],
                'credit_units_snapshot' => (int) $snapshot['units'],
                'semester_snapshot' => $snapshot['semester'],
                'level_snapshot' => (int) $snapshot['level'],
            ]);

            HistoricalCourseRegistrationApproval::query()->create([
                'registered_course_id' => $registration->id,
                'academic_detail_id' => $student->id,
                'department_course_id' => $offering->id,
                'approved_by' => $actor->id,
                'academic_session' => $session,
                'reason' => trim($reason),
                'verified_course_snapshot' => $snapshot,
                'approved_at' => now(),
            ]);

            return $registration;
        });
    }

    private function authorizeActor(User $actor, int $departmentId): void
    {
        $authorized = $actor->capabilities()
            ->where('capability', self::CAPABILITY)
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('department_id')->orWhere('department_id', $departmentId))
            ->exists();

        if (!$authorized) {
            throw new AuthorizationException('You are not authorized to approve course-registration corrections for this department.');
        }
    }
}
