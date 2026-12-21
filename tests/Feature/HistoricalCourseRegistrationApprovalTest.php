<?php

namespace Tests\Feature;

use App\Models\AcademicDetail;
use App\Models\Course;
use App\Models\Department;
use App\Models\DepartmentCourse;
use App\Models\HistoricalCourseRegistrationApproval;
use App\Models\Programme;
use App\Models\RegisteredCourse;
use App\Models\StudentCourse;
use App\Models\StudentLevel;
use App\Models\User;
use App\Models\UserCapability;
use App\Services\HistoricalCourseRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoricalCourseRegistrationApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_department_staff_can_add_audited_registration_to_original_session(): void
    {
        [$actor, $studentDetail, $offering, $level] = $this->records();

        $registration = app(HistoricalCourseRegistrationService::class)->approve(
            $actor,
            $studentDetail,
            $offering,
            '2024/2025',
            ['code' => 'BIO201', 'title' => 'Historical Biology', 'units' => 3, 'semester' => 'second', 'level' => $level->id],
            'Approved by department memo BIO/24/17 after checking the exam attendance.'
        );

        $this->assertDatabaseHas('registered_courses', [
            'id' => $registration->id,
            'academic_detail_id' => $studentDetail->id,
            'department_course_id' => $offering->id,
            'academic_session' => '2024/2025',
            'course_code_snapshot' => 'BIO201',
            'course_title_snapshot' => 'Historical Biology',
            'semester_snapshot' => 'second',
            'level_snapshot' => $level->id,
        ]);
        $this->assertDatabaseHas('historical_course_registration_approvals', [
            'registered_course_id' => $registration->id,
            'approved_by' => $actor->id,
            'academic_session' => '2024/2025',
        ]);
        $this->assertContains('2024/2025', RegisteredCourse::where('academic_detail_id', $studentDetail->id)->pluck('academic_session'));

        try {
            app(HistoricalCourseRegistrationService::class)->approve($actor, $studentDetail, $offering, '2024/2025', [
                'code' => 'BIO201', 'title' => 'Historical Biology', 'units' => 3, 'semester' => 'second', 'level' => $level->id,
            ], 'Approved by department memo BIO/24/17 after checking the exam attendance.');
            $this->fail('Expected duplicate historical registration to be blocked.');
        } catch (\Illuminate\Validation\ValidationException) {
            $this->assertDatabaseCount('registered_courses', 1);
            $this->assertDatabaseCount('historical_course_registration_approvals', 1);
        }
    }

    public function test_department_scope_is_enforced(): void
    {
        [$actor, $studentDetail, $offering, $level, $otherDepartment] = $this->records();
        $capability = UserCapability::where('user_id', $actor->id)->firstOrFail();
        $capability->update(['department_id' => $otherDepartment->id]);

        try {
            app(HistoricalCourseRegistrationService::class)->approve($actor, $studentDetail, $offering, '2024/2025', [
                'code' => 'BIO201', 'title' => 'Biology', 'units' => 3, 'semester' => 'second', 'level' => $level->id,
            ], 'Approved by department memo BIO/24/17.');
            $this->fail('Expected a department authorization failure.');
        } catch (\Illuminate\Auth\Access\AuthorizationException) {
            $this->assertDatabaseCount('registered_courses', 0);
        }
    }

    /** @return array{User, AcademicDetail, DepartmentCourse, StudentLevel, Department} */
    private function records(): array
    {
        $department = Department::create(['name' => 'Biology ' . uniqid()]);
        $otherDepartment = Department::create(['name' => 'Chemistry ' . uniqid()]);
        $programme = Programme::create(['id' => 7, 'name' => 'Undergraduate ' . uniqid(), 'abv' => 'UG']);
        $level = StudentLevel::create(['level' => '200']);
        $course = Course::create(['name' => 'Biology', 'department_id' => $department->id, 'programme_id' => $programme->id]);

        $actor = User::factory()->create(['role' => 'staff']);
        UserCapability::create([
            'user_id' => $actor->id,
            'capability' => HistoricalCourseRegistrationService::CAPABILITY,
            'department_id' => $department->id,
            'is_active' => true,
            'granted_by' => $actor->id,
        ]);
        $student = User::factory()->create(['role' => 'student', 'programme_id' => $programme->id]);
        $studentDetail = AcademicDetail::forceCreate([
            'user_id' => $student->id,
            'matric_no' => 'BIO/' . strtoupper(uniqid()),
            'course_id' => $course->id,
            'programme_id' => $programme->id,
            'department_id' => $department->id,
            'student_level_id' => $level->id,
            'admission_session' => '2023/2024',
        ]);
        $studentCourse = StudentCourse::create([
            'code' => 'BIO201', 'title' => 'Biology', 'units' => '3', 'student_level_id' => $level->id, 'semester' => 2,
        ]);
        $offering = DepartmentCourse::create([
            'department_id' => $department->id, 'student_course_id' => $studentCourse->id, 'units' => 3,
        ]);

        return [$actor, $studentDetail, $offering, $level, $otherDepartment];
    }
}
