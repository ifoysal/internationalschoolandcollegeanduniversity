<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\DocumentTemplate;
use App\Models\Employee;
use App\Models\Institution;
use App\Models\IssuedDocument;
use App\Models\Notice;
use App\Models\NoticeRecipient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCommunicationTest extends TestCase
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

    private function userWithPermissions(array $permissionKeys, ?string $institutionId = null): User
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
            'institution_id' => $institutionId ?? $this->institution->id,
            'password' => Hash::make('secret-password'),
            'must_change_password' => false,
        ]);
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    public function test_notice_lifecycle_and_audience_fanout(): void
    {
        $admin = $this->userWithPermissions(['notices.view', 'notices.manage']);
        $studentUser = $this->userWithPermissions(['files.view']);
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id' => $studentUser->id, 'student_no' => 'STU-N1', 'status' => 'active',
        ]);

        $this->actingAs($admin)->post(route('admin.notices.store'), [
            'title' => 'Exam schedule', 'body' => 'Finals start Monday.',
            'audience' => 'students', 'campus_id' => $this->campus->id,
        ])->assertRedirect(route('admin.notices.index'));

        $notice = Notice::firstOrFail();
        $this->assertSame('draft', $notice->status);

        // Publish fans out to student users only.
        $this->actingAs($admin)->post(route("admin.notices.publish", $notice))->assertRedirect();
        $this->assertSame('published', $notice->fresh()->status);
        $this->assertSame(1, NoticeRecipient::where('notice_id', $notice->id)->count());
        $this->assertSame($studentUser->id, NoticeRecipient::firstOrFail()->user_id);

        // Published notices are immutable.
        $this->actingAs($admin)->put(route('admin.notices.update', $notice), [
            'title' => 'Changed', 'body' => 'x', 'audience' => 'all',
        ])->assertStatus(422);

        // Archive works, recipients preserved.
        $this->actingAs($admin)->post(route('admin.notices.archive', $notice))->assertRedirect();
        $this->assertSame('archived', $notice->fresh()->status);
    }

    public function test_document_issue_verify_revoke(): void
    {
        $admin = $this->userWithPermissions(['documents.view', 'documents.manage']);
        $studentUser = $this->userWithPermissions(['files.view']);
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id' => $studentUser->id, 'student_no' => 'STU-D1', 'status' => 'active',
        ]);
        DocumentTemplate::create([
            'institution_id' => $this->institution->id, 'key' => 'bonafide',
            'name_en' => 'Bonafide Certificate', 'document_type' => 'certificate', 'status' => 'active',
        ]);
        $template = DocumentTemplate::firstOrFail();

        // Template save via UI.
        $this->actingAs($admin)->post(route('admin.issued-documents.templates.store'), [
            'key' => 'transfer', 'name_en' => 'Transfer Certificate',
            'document_type' => 'certificate', 'body' => 'Body',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.issued-documents.store'), [
            'document_template_id' => $template->id,
            'document_type' => 'certificate', 'subject_type' => 'student',
            'subject_id' => $student->id, 'issued_at' => now()->toDateString(),
        ])->assertRedirect();

        $doc = IssuedDocument::firstOrFail();
        $this->assertSame('issued', $doc->status);
        $this->assertNotEmpty($doc->verification_token);
        $this->assertSame('DOC-'.now()->format('Ym').'-0001', $doc->document_no);
        $this->assertSame('STU-D1', $doc->payload['student_no']);

        // Public verification shows valid.
        $this->get(route('public.documents.verify', $doc->verification_token))
            ->assertOk()->assertSee('Valid document')->assertSee($doc->document_no);

        // Wrong token → not found.
        $this->get(route('public.documents.verify', 'bogus-token'))
            ->assertOk()->assertSee('not found');

        // Revoke → verification fails.
        $this->actingAs($admin)->post(route('admin.issued-documents.revoke', $doc))->assertRedirect();
        $this->assertSame('revoked', $doc->fresh()->status);
        $this->get(route('public.documents.verify', $doc->verification_token))
            ->assertOk()->assertSee('revoked');
    }

    public function test_document_rejects_foreign_subject(): void
    {
        $admin = $this->userWithPermissions(['documents.view', 'documents.manage']);
        $other = Institution::create(['name_en' => 'Other', 'status' => 'active']);
        $foreignStudent = Student::create([
            'institution_id' => $other->id, 'student_no' => 'STU-X', 'status' => 'active',
        ]);

        $this->actingAs($admin)->post(route('admin.issued-documents.store'), [
            'document_type' => 'letter', 'subject_type' => 'student',
            'subject_id' => $foreignStudent->id,
        ])->assertStatus(422);
    }

    public function test_notification_templates_and_permission_gates(): void
    {
        $admin = $this->userWithPermissions(['notifications.view', 'notifications.manage']);
        $this->actingAs($admin)->post(route('admin.notifications.templates.store'), [
            'key' => 'fee_reminder', 'channel' => 'sms', 'locale' => 'bn',
            'subject' => null, 'body' => 'আপনার বকেয়া {{amount}}',
        ])->assertRedirect();
        $this->assertDatabaseHas('notification_templates', ['key' => 'fee_reminder', 'channel' => 'sms']);

        $outsider = $this->userWithPermissions(['announcements.view']);
        $this->actingAs($outsider)->get(route('admin.notices.index'))->assertForbidden();
        $this->actingAs($outsider)->get(route('admin.issued-documents.index'))->assertForbidden();
        $this->actingAs($outsider)->get(route('admin.notifications.index'))->assertForbidden();
    }
}
