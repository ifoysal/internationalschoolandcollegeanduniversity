<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\EducationLevel;
use App\Models\Employee;
use App\Models\Institution;
use App\Models\Program;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RolePortalTest extends TestCase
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

    private function makeUser(string $roleKey): User
    {
        $role = Role::firstOrCreate(
            ['institution_id' => null, 'key' => $roleKey],
            ['name' => ucfirst($roleKey), 'is_system' => true],
        );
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

    private function enrollmentFixture(): array
    {
        $year = AcademicYear::firstOrCreate(
            ['institution_id' => $this->institution->id, 'name' => '2026'],
            ['starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open'],
        );
        $level = EducationLevel::firstOrCreate(
            ['code' => 'sec'],
            ['name_en' => 'Secondary', 'category' => 'secondary'],
        );
        $program = Program::firstOrCreate(
            ['campus_id' => $this->campus->id, 'code' => 'HSC'],
            ['education_level_id' => $level->id, 'name_en' => 'HSC', 'status' => 'active'],
        );
        $class = SchoolClass::firstOrCreate(
            ['campus_id' => $this->campus->id, 'program_id' => $program->id, 'name_en' => 'Class 11'],
            ['education_level_id' => $level->id, 'sequence' => 1],
        );
        $section = Section::firstOrCreate(
            ['class_id' => $class->id, 'academic_year_id' => $year->id, 'name' => 'A'],
            [],
        );

        return [$year, $program, $class, $section];
    }

    public function test_student_role_lands_on_student_portal(): void
    {
        $user = $this->makeUser('student');
        $fixture = $this->enrollmentFixture();
        [$year, $program, $class, $section] = $fixture;
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id' => $user->id, 'student_no' => 'STU-PORTAL', 'status' => 'active',
        ]);
        StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campus->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'section_id' => $section->id,
            'status' => 'active', 'started_on' => '2026-01-10',
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertRedirect(route('student.dashboard'));

        $this->actingAs($user)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('STU-PORTAL');
    }

    public function test_teacher_role_lands_on_teacher_portal_with_employee_data(): void
    {
        $user = $this->makeUser('teacher');
        Employee::create([
            'user_id' => $user->id, 'campus_id' => $this->campus->id,
            'employee_no' => 'EMP-T1', 'status' => 'active',
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertRedirect(route('teacher.dashboard'));

        $this->actingAs($user)->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertSee('EMP-T1');
    }

    public function test_staff_role_lands_on_staff_portal(): void
    {
        $user = $this->makeUser('staff');
        Employee::create([
            'user_id' => $user->id, 'campus_id' => $this->campus->id,
            'employee_no' => 'EMP-S1', 'status' => 'active',
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertRedirect(route('staff.dashboard'));

        $this->actingAs($user)->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('EMP-S1');
    }

    public function test_portal_notices_index_and_mark_read(): void
    {
        foreach (['student', 'teacher', 'staff'] as $roleKey) {
            $user = $this->makeUser($roleKey);
            $notice = \App\Models\Notice::create([
                'institution_id' => $this->institution->id,
                'campus_id' => $this->campus->id,
                'title' => "Notice for {$roleKey}",
                'body' => 'Body',
                'audience' => 'all',
                'status' => 'published',
                'published_at' => now()->subHour(),
            ]);
            \App\Models\NoticeRecipient::create([
                'notice_id' => $notice->id, 'user_id' => $user->id,
            ]);

            $dashboard = "{$roleKey}.dashboard";
            $this->actingAs($user)->get(route("{$roleKey}.notices.index"))
                ->assertOk()
                ->assertSee("Notice for {$roleKey}");

            $this->actingAs($user)->post(route("{$roleKey}.notices.read"))
                ->assertRedirect();

            $this->assertNotNull(
                \App\Models\NoticeRecipient::where('notice_id', $notice->id)
                    ->where('user_id', $user->id)->value('read_at'),
                "{$roleKey} notices not marked read"
            );
        }
    }

    public function test_teacher_leave_apply_redirects_back_to_teacher_dashboard(): void
    {
        $user = $this->makeUser('teacher');
        $role = $user->roles()->first();
        $permission = \App\Models\Permission::firstOrCreate(
            ['key' => 'leave.apply'], ['module' => 'hr', 'description' => 'leave.apply'],
        );
        $role->permissions()->attach($permission->id);
        $user->flushAuthzCache();

        Employee::create([
            'user_id' => $user->id, 'campus_id' => $this->campus->id,
            'employee_no' => 'EMP-L9', 'status' => 'active',
        ]);
        $type = \App\Models\LeaveType::create([
            'campus_id' => null, 'code' => 'CL', 'name_en' => 'Casual Leave',
            'is_paid' => true, 'max_days' => 10,
        ]);

        $this->actingAs($user)
            ->from(route('teacher.dashboard'))
            ->post(route('teacher.leave.store'), [
                'leave_type_id' => $type->id,
                'from_date' => '2026-03-01',
                'to_date' => '2026-03-03',
            ])
            ->assertRedirect(route('teacher.dashboard'));

        $this->assertDatabaseHas('leave_applications', [
            'applicant_user_id' => $user->id,
            'leave_type_id' => $type->id,
            'status' => 'pending',
        ]);
    }
}
