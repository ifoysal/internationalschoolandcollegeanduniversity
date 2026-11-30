<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\ExportBatch;
use App\Models\Institution;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ScheduledReport;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\SchoolClass;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campus;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name_en' => 'Test Inst', 'status' => 'active']);
        $this->campus = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'MAIN',
            'name_en' => 'Main Campus', 'status' => 'active',
        ]);
    }

    private function userWithPermissions(array $permissionKeys): User
    {
        $role = Role::create([
            'institution_id' => null, 'key' => 'test_'.uniqid(),
            'name' => 'Test Role', 'is_system' => false,
        ]);
        foreach ($permissionKeys as $key) {
            $permission = Permission::firstOrCreate(
                ['key' => $key],
                ['module' => explode('.', $key)[0], 'description' => $key],
            );
            $role->permissions()->attach($permission->id);
        }
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'),
            'must_change_password' => false,
        ]);
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);
        $user->campusAssignments()->create([
            'campus_id' => $this->campus->id, 'access_level' => 'member',
        ]);

        return $user;
    }

    public function test_report_catalog_and_run(): void
    {
        $admin = $this->userWithPermissions(['reports.view']);

        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk()
            ->assertSee('Students by class')->assertSee('Fee collection');

        // Seed an enrollment so the report has a row.
        $level = \App\Models\EducationLevel::create(['code' => 'sec', 'name_en' => 'Secondary', 'category' => 'secondary']);
        $program = \App\Models\Program::create([
            'campus_id' => $this->campus->id, 'education_level_id' => $level->id,
            'code' => 'P1', 'slug' => 'p1', 'name_en' => 'Program 1', 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $this->campus->id, 'program_id' => $program->id,
            'education_level_id' => $level->id,
            'name_en' => 'Class 6', 'sequence' => 1,
        ]);
        $student = Student::create([
            'institution_id' => $this->institution->id, 'student_no' => 'STU-R1', 'status' => 'active',
        ]);
        $year = \App\Models\AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'active',
        ]);
        StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campus->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'status' => 'active', 'started_on' => '2026-01-01',
        ]);

        $this->actingAs($admin)->get(route('admin.reports.show', 'academic.students-by-class'))
            ->assertOk()->assertSee('Class 6')->assertSee('Main Campus');
    }

    public function test_csv_export_logs_batch(): void
    {
        $admin = $this->userWithPermissions(['reports.view']);

        $method = PaymentMethod::create([
            'key' => 'cash',
            'name_en' => 'Cash', 'name_bn' => 'ক্যাশ', 'is_active' => true,
        ]);
        Payment::create([
            'institution_id' => $this->institution->id, 'campus_id' => $this->campus->id,
            'receipt_no' => 'RCP-1', 'method_id' => $method->id,
            'amount_poisha' => 50000, 'status' => 'verified',
            'received_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.export', 'finance.fee-collection'));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));

        $batch = ExportBatch::firstOrFail();
        $this->assertSame('finance.fee-collection', $batch->report_key);
        $this->assertSame('completed', $batch->status);
        $this->assertGreaterThanOrEqual(0, $batch->row_count);
    }

    public function test_scheduled_reports(): void
    {
        $admin = $this->userWithPermissions(['reports.view', 'reports.schedule']);

        $this->actingAs($admin)->post(route('admin.reports.schedules.store'), [
            'name' => 'Weekly fees', 'report_key' => 'finance.fee-collection',
            'frequency' => 'weekly', 'recipients' => 'a@x.com, b@x.com',
        ])->assertRedirect(route('admin.reports.index'));

        $schedule = ScheduledReport::firstOrFail();
        $this->assertSame(['a@x.com', 'b@x.com'], $schedule->recipients);
        $this->assertNotNull($schedule->next_run_at);

        // Bad report key rejected.
        $this->actingAs($admin)->post(route('admin.reports.schedules.store'), [
            'name' => 'Bad', 'report_key' => 'nope', 'frequency' => 'daily',
        ])->assertSessionHasErrors('report_key');

        $this->actingAs($admin)->delete(route('admin.reports.schedules.destroy', $schedule))
            ->assertRedirect();
        $this->assertDatabaseMissing('scheduled_reports', ['id' => $schedule->id]);
    }

    public function test_reports_require_permission_and_scope(): void
    {
        $outsider = $this->userWithPermissions(['announcements.view']);
        $this->actingAs($outsider)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($outsider)->get(route('admin.reports.show', 'academic.students-by-class'))->assertForbidden();
        $this->actingAs($outsider)->get(route('admin.reports.export', 'academic.students-by-class'))->assertForbidden();
    }
}
