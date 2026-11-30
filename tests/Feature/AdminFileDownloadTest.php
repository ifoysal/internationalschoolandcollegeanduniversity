<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\FileAccessLog;
use App\Models\FileUpload;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminFileDownloadTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campus;

    protected function setUp(): void
    {
        parent::setUp();
        $this->institution = Institution::create(['name_en' => 'I', 'status' => 'active']);
        $this->campus = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'MAIN',
            'name_en' => 'Main', 'status' => 'active',
        ]);
        Storage::fake('local');
        Storage::disk('local')->put('docs/cert.pdf', 'pdf-bytes');
    }

    private function userWithPermissions(array $keys): User
    {
        $role = Role::create([
            'institution_id' => null, 'key' => 'test_'.uniqid(),
            'name' => 'T', 'is_system' => false,
        ]);
        foreach ($keys as $key) {
            $permission = Permission::firstOrCreate(
                ['key' => $key], ['module' => explode('.', $key)[0], 'description' => $key],
            );
            $role->permissions()->attach($permission->id);
        }
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('x'), 'must_change_password' => false,
        ]);
        UserRole::create(['user_id' => $user->id, 'role_id' => $role->id, 'starts_on' => now()->subDay()->toDateString()]);

        return $user;
    }

    private function file(): FileUpload
    {
        return FileUpload::create([
            'uploader_id' => null, 'disk' => 'local', 'path' => 'docs/cert.pdf',
            'original_name' => 'cert.pdf', 'mime_type' => 'application/pdf',
            'size_bytes' => 9, 'visibility' => 'private',
        ]);
    }

    public function test_admin_downloads_student_document_and_it_is_logged(): void
    {
        $admin = $this->userWithPermissions(['students.view']);
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'student_no' => 'S-1', 'status' => 'active',
        ]);
        $doc = StudentDocument::create([
            'student_id' => $student->id, 'type' => 'certificate',
            'file_id' => $this->file()->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.student-documents.download', $doc))
            ->assertOk();

        $log = FileAccessLog::sole();
        $this->assertSame('download', $log->action);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame($doc->file_id, $log->file_upload_id);
    }

    public function test_admin_downloads_employee_document(): void
    {
        $admin = $this->userWithPermissions(['employees.view']);
        // Campus-scoped staff need a campus grant matching the employee.
        \App\Models\UserCampusAssignment::create([
            'user_id' => $admin->id, 'campus_id' => $this->campus->id,
            'access_level' => \App\Models\UserCampusAssignment::LEVEL_MEMBER,
        ]);
        $employee = Employee::create([
            'campus_id' => $this->campus->id, 'employee_no' => 'E-1',
            'status' => 'active', 'joined_on' => '2024-01-01',
        ]);
        $doc = EmployeeDocument::create([
            'employee_id' => $employee->id, 'doc_type' => 'nid', 'title' => 'NID',
            'file_id' => $this->file()->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.employee-documents.download', $doc))
            ->assertOk();
        $this->assertSame(1, FileAccessLog::count());
    }

    public function test_campus_scoped_admin_cannot_download_other_campus_employee_document(): void
    {
        $campusB = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'C2',
            'name_en' => 'Second', 'status' => 'active',
        ]);
        $admin = $this->userWithPermissions(['employees.view']);
        \App\Models\UserCampusAssignment::create([
            'user_id' => $admin->id, 'campus_id' => $campusB->id,
            'access_level' => \App\Models\UserCampusAssignment::LEVEL_MEMBER,
        ]);
        $employee = Employee::create([
            'campus_id' => $this->campus->id, 'employee_no' => 'E-9',
            'status' => 'active', 'joined_on' => '2024-01-01',
        ]);
        $doc = EmployeeDocument::create([
            'employee_id' => $employee->id, 'doc_type' => 'nid', 'title' => 'NID',
            'file_id' => $this->file()->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.employee-documents.download', $doc))
            ->assertForbidden();
        $this->assertSame(0, FileAccessLog::count());
    }

    public function test_cross_institution_document_not_found(): void
    {
        $admin = $this->userWithPermissions(['students.view']);
        $other = Institution::create(['name_en' => 'Other', 'status' => 'active']);
        $student = Student::create([
            'institution_id' => $other->id, 'student_no' => 'S-X', 'status' => 'active',
        ]);
        $doc = StudentDocument::create([
            'student_id' => $student->id, 'type' => 'certificate',
            'file_id' => $this->file()->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.student-documents.download', $doc))
            ->assertNotFound();
        $this->assertSame(0, FileAccessLog::count());
    }

    public function test_requires_permission(): void
    {
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('x'), 'must_change_password' => false,
        ]);
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'student_no' => 'S-2', 'status' => 'active',
        ]);
        $doc = StudentDocument::create([
            'student_id' => $student->id, 'type' => 'certificate',
            'file_id' => $this->file()->id,
        ]);

        $this->actingAs($user)
            ->get(route('admin.student-documents.download', $doc))
            ->assertForbidden();
    }
}
