<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Livewire\Admin\CourseRegistrationLevelCorrections;
use App\Models\AcademicDetail;
use App\Models\Coordinator;
use App\Models\Course;
use App\Models\CourseRegistrationLevelCorrection;
use App\Models\Department;
use App\Models\DepartmentCourse;
use App\Models\Programme;
use App\Models\RegisteredCourse;
use App\Models\Result;
use App\Models\StudentCourse;
use App\Models\StudentLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCourseRegistrationLevelCorrectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_correct_registration_and_result_level_snapshots(): void
    {
        $programme = Programme::create(['name' => 'Undergraduate', 'abv' => 'UG']);
        $department = Department::create(['name' => 'Architecture']);
        $level100 = StudentLevel::create(['level' => '100']);
        $level200 = StudentLevel::create(['level' => '200']);
        $course = Course::create([
            'name' => 'Architecture',
            'department_id' => $department->id,
            'programme_id' => $programme->id,
        ]);
        $studentCourse = StudentCourse::create([
            'code' => 'FUBK_ARC216',
            'title' => 'Descriptive Geometry II',
            'units' => 2,
            'student_level_id' => $level200->id,
            'semester' => 2,
        ]);
        $departmentCourse = DepartmentCourse::create([
            'department_id' => $department->id,
            'student_course_id' => $studentCourse->id,
            'units' => 2,
        ]);
        $admin = $this->user('admin', $programme->id);
        $student = $this->user('student', $programme->id);
        $coordinator100 = $this->user('coordinator', $programme->id);
        $coordinator200 = $this->user('coordinator', $programme->id);
        $oldCoordinator = Coordinator::create([
            'user_id' => $coordinator100->id,
            'course_id' => $course->id,
            'department_id' => $department->id,
            'student_level_id' => $level100->id,
            'academic_session' => '2024/2025',
        ]);
        $targetCoordinator = Coordinator::create([
            'user_id' => $coordinator200->id,
            'course_id' => $course->id,
            'department_id' => $department->id,
            'student_level_id' => $level200->id,
            'academic_session' => '2024/2025',
        ]);
        $academicDetail = AcademicDetail::forceCreate([
            'user_id' => $student->id,
            'matric_no' => 'ARC/2024/001',
            'course_id' => $course->id,
            'programme_id' => $programme->id,
            'department_id' => $department->id,
            'student_level_id' => $level200->id,
            'admission_session' => '2024/2025',
            'coordinator_id' => $targetCoordinator->id,
        ]);
        $registration = RegisteredCourse::create([
            'department_course_id' => $departmentCourse->id,
            'academic_detail_id' => $academicDetail->id,
            'student_level_id' => $level100->id,
            'level_snapshot' => $level100->id,
            'units' => 2,
            'academic_session' => '2025/2026',
        ]);
        $result = Result::create([
            'user_id' => $student->id,
            'registered_course_id' => $registration->id,
            'department_course_id' => $departmentCourse->id,
            'academic_detail_id' => $academicDetail->id,
            'semester' => 'second',
            'academic_session' => '2025/2026',
            'credit_units' => 2,
            'level_snapshot' => $level100->id,
            'status' => 'submitted',
            'coordinator_id' => $oldCoordinator->id,
        ]);

        $component = Livewire::actingAs($admin)
            ->test(CourseRegistrationLevelCorrections::class)
            ->set('courseCode', $studentCourse->code)
            ->call('previewCorrection')
            ->assertSet('previewRegistrationCount', 1)
            ->assertSet('previewResultCount', 1)
            ->assertSet('previewBlockers', [])
            ->set('reason', 'Verified against the approved 200 Level course catalogue.')
            ->set('confirmationText', 'CORRECT LEVEL')
            ->call('correctLevels')
            ->assertHasNoErrors();

        $registration->refresh();
        $result->refresh();

        $this->assertSame($level200->id, $registration->student_level_id);
        $this->assertSame($level200->id, $registration->level_snapshot);
        $this->assertSame($level200->id, $result->level_snapshot);
        $this->assertSame($targetCoordinator->id, $result->coordinator_id);
        $this->assertDatabaseHas('course_registration_level_corrections', [
            'course_code' => 'FUBK_ARC216',
            'registration_count' => 1,
            'result_count' => 1,
            'corrected_by' => $admin->id,
        ]);
        $this->assertTrue(CourseRegistrationLevelCorrection::query()->exists());

        $component->call('previewCorrection')->assertSet('previewRegistrationCount', 0);
    }

    public function test_correction_is_blocked_for_released_results(): void
    {
        $programme = Programme::create(['name' => 'Undergraduate Blocked', 'abv' => 'UG']);
        $department = Department::create(['name' => 'Architecture Blocked']);
        $level100 = StudentLevel::create(['level' => '100']);
        $level200 = StudentLevel::create(['level' => '200']);
        $course = Course::create([
            'name' => 'Architecture Blocked',
            'department_id' => $department->id,
            'programme_id' => $programme->id,
        ]);
        $studentCourse = StudentCourse::create([
            'code' => 'BLOCK216',
            'title' => 'Blocked Correction Course',
            'units' => 2,
            'student_level_id' => $level200->id,
            'semester' => 2,
        ]);
        $departmentCourse = DepartmentCourse::create([
            'department_id' => $department->id,
            'student_course_id' => $studentCourse->id,
            'units' => 2,
        ]);
        $admin = $this->user('admin', $programme->id);
        $student = $this->user('student', $programme->id);
        $coordinator = Coordinator::create([
            'user_id' => $this->user('coordinator', $programme->id)->id,
            'course_id' => $course->id,
            'department_id' => $department->id,
            'student_level_id' => $level200->id,
            'academic_session' => '2024/2025',
        ]);
        $academicDetail = AcademicDetail::forceCreate([
            'user_id' => $student->id,
            'matric_no' => 'ARC/BLOCKED/001',
            'course_id' => $course->id,
            'programme_id' => $programme->id,
            'department_id' => $department->id,
            'student_level_id' => $level200->id,
            'admission_session' => '2024/2025',
            'coordinator_id' => $coordinator->id,
        ]);
        $registration = RegisteredCourse::create([
            'department_course_id' => $departmentCourse->id,
            'academic_detail_id' => $academicDetail->id,
            'student_level_id' => $level100->id,
            'level_snapshot' => $level100->id,
            'units' => 2,
            'academic_session' => '2025/2026',
        ]);
        Result::create([
            'user_id' => $student->id,
            'registered_course_id' => $registration->id,
            'department_course_id' => $departmentCourse->id,
            'academic_detail_id' => $academicDetail->id,
            'semester' => 'second',
            'academic_session' => '2025/2026',
            'credit_units' => 2,
            'level_snapshot' => $level100->id,
            'status' => 'released',
            'coordinator_id' => $coordinator->id,
        ]);

        Livewire::actingAs($admin)
            ->test(CourseRegistrationLevelCorrections::class)
            ->set('courseCode', $studentCourse->code)
            ->call('previewCorrection')
            ->assertSet('previewRegistrationCount', 1)
            ->assertSet('previewBlockers', fn (array $blockers): bool => count($blockers) === 1);
    }

    private function user(string $role, int $programmeId): User
    {
        return User::create([
            'email' => $role.'-'.uniqid().'@example.com',
            'role' => $role,
            'programme_id' => $programmeId,
            'surname' => ucfirst($role),
            'firstname' => 'Test',
            'password' => bcrypt('password'),
            'vpassword' => 'password',
        ]);
    }
}
