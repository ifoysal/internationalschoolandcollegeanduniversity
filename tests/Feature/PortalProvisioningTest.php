<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Guardian;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalProvisioningTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campus;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name_en' => 'Inst', 'status' => 'active']);
        $this->campus = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'A',
            'name_en' => 'Campus A', 'type' => 'mixed', 'status' => 'active',
        ]);
    }

    private function manager(): User
    {
        $role = Role::create([
            'institution_id' => null, 'key' => 'mgr_'.uniqid(),
            'name' => 'Manager', 'is_system' => false,
        ]);
        foreach (['students.manage', 'students.view'] as $key) {
            $permission = Permission::firstOrCreate(['key' => $key], ['module' => 'students', 'description' => $key]);
            $role->permissions()->attach($permission->id);
        }
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'),
            'status' => 'active',
        ]);
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    private function student(): Student
    {
        return Student::create([
            'institution_id' => $this->institution->id,
            'student_no' => 'STU-'.uniqid(), 'status' => 'active',
        ]);
    }

    public function test_provision_student_account_creates_user_and_role(): void
    {
        $manager = $this->manager();
        $student = $this->student();

        $response = $this->actingAs($manager)->post(
            route('admin.students.portal-account.store', $student),
            ['phone' => '01711111111', 'full_name_en' => 'Test Student'],
        );

        $response->assertRedirect(route('admin.students.show', $student));
        $response->assertSessionHas('temp_password');

        $student->refresh();
        $this->assertNotNull($student->user_id);

        $user = User::find($student->user_id);
        $this->assertSame('01711111111', $user->phone);
        $this->assertTrue($user->must_change_password);
        $this->assertTrue($user->hasRole('student'));
        $this->assertSame('Test Student', $user->profile?->full_name_en);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'student.portal_account',
            'subject_id' => $student->id,
        ]);
    }

    public function test_provision_is_idempotent_and_rejects_second_account(): void
    {
        $manager = $this->manager();
        $student = $this->student();

        $this->actingAs($manager)->post(
            route('admin.students.portal-account.store', $student),
            ['phone' => '01711111111'],
        )->assertRedirect();

        $this->actingAs($manager)->post(
            route('admin.students.portal-account.store', $student),
            ['phone' => '01722222222'],
        )->assertSessionHasErrors('account');
    }

    public function test_provision_guardian_account_grants_parent_role(): void
    {
        $manager = $this->manager();
        $student = $this->student();
        $guardian = Guardian::create([
            'name' => 'Guardian One', 'phone' => '01800000000',
        ]);
        StudentGuardian::create([
            'student_id' => $student->id, 'guardian_id' => $guardian->id,
            'relation' => 'father', 'is_primary' => true,
        ]);

        $response = $this->actingAs($manager)->post(
            route('admin.students.guardians.portal-account.store', [$student, $guardian]),
            ['phone' => '01800000000'],
        );

        $response->assertRedirect(route('admin.students.show', $student));

        $guardian->refresh();
        $this->assertNotNull($guardian->user_id);
        $this->assertTrue(User::find($guardian->user_id)->hasRole('parent'));
    }

    public function test_guardian_must_be_linked_to_student(): void
    {
        $manager = $this->manager();
        $student = $this->student();
        $otherStudent = $this->student();
        $guardian = Guardian::create(['name' => 'G', 'phone' => '01900000000']);
        StudentGuardian::create([
            'student_id' => $otherStudent->id, 'guardian_id' => $guardian->id,
            'relation' => 'mother',
        ]);

        $this->actingAs($manager)->post(
            route('admin.students.guardians.portal-account.store', [$student, $guardian]),
            ['phone' => '01900000000'],
        )->assertNotFound();
    }

    public function test_link_existing_user_by_id(): void
    {
        $manager = $this->manager();
        $student = $this->student();
        $existing = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('x'), 'status' => 'active',
        ]);

        $this->actingAs($manager)->post(
            route('admin.students.portal-account.store', $student),
            ['user_id' => $existing->id],
        )->assertRedirect();

        $this->assertSame($existing->id, $student->fresh()->user_id);
        $this->assertTrue($existing->fresh()->hasRole('student'));
        $this->assertFalse($existing->fresh()->must_change_password);
    }

    public function test_requires_identifier_when_not_linking(): void
    {
        $manager = $this->manager();
        $student = $this->student();

        $this->actingAs($manager)->post(
            route('admin.students.portal-account.store', $student),
            [],
        )->assertSessionHasErrors('phone');
    }
}
