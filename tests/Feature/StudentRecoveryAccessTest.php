<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Livewire\Admin\Settings;
use App\Models\Programme;
use App\Models\User;
use App\Models\UserCapability;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class StudentRecoveryAccessTest extends TestCase
{
    use RefreshDatabase;

    private Programme $programme;

    protected function setUp(): void
    {
        parent::setUp();

        $this->programme = Programme::create(['name' => 'Test Programme', 'abv' => 'TP']);
    }

    public function test_cit_role_can_find_and_reset_a_student_password(): void
    {
        $cit = $this->makeUser('cit');
        $student = $this->makeUser('student', ['phone' => '08012345678']);

        Livewire::actingAs($cit)
            ->test(Settings::class)
            ->set('recoveryPhone', '08012345678')
            ->call('findStudent')
            ->assertSet('recoveredStudent.id', $student->id)
            ->set('newStudentPassword', 'new-secret')
            ->call('resetStudentPassword');

        $this->assertTrue(Hash::check('new-secret', $student->fresh()->password));
    }

    public function test_user_with_cit_capability_can_find_a_student(): void
    {
        $staff = $this->makeUser('lecturer');
        UserCapability::create([
            'user_id' => $staff->id,
            'capability' => 'cit',
            'is_active' => true,
        ]);
        $this->makeUser('student', ['phone' => '08012345678']);

        Livewire::actingAs($staff)
            ->test(Settings::class)
            ->set('recoveryPhone', '08012345678')
            ->call('findStudent')
            ->assertHasNoErrors();
    }

    public function test_staff_without_cit_access_cannot_use_recovery_actions(): void
    {
        $staff = $this->makeUser('lecturer');

        Livewire::actingAs($staff)
            ->test(Settings::class)
            ->call('findStudent')
            ->assertForbidden();
    }

    private function makeUser(string $role, array $attributes = []): User
    {
        return User::create(array_merge([
            'id' => (string) Str::uuid(),
            'programme_id' => $this->programme->id,
            'email' => $role . '_' . uniqid() . '@example.com',
            'role' => $role,
            'surname' => 'Test',
            'firstname' => ucfirst($role),
            'password' => bcrypt('secret'),
            'vpassword' => 'secret',
            'email_verified_at' => now(),
        ], $attributes));
    }
}
