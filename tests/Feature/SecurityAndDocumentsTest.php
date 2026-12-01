<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\EducationLevel;
use App\Models\Institution;
use App\Models\Invoice;
use App\Models\Permission;
use App\Models\Program;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\SemesterResult;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\TranscriptRecord;
use App\Models\User;
use App\Models\UserRole;
use App\Models\UserSession;
use App\Support\PdfFonts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityAndDocumentsTest extends TestCase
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

    private function makeUser(array $permissions = [], ?string $campusId = null): User
    {
        $role = Role::create([
            'institution_id' => null, 'key' => 't_'.uniqid(),
            'name' => 'T', 'is_system' => false,
        ]);
        foreach ($permissions as $key) {
            $p = Permission::firstOrCreate(['key' => $key], ['module' => explode('.', $key)[0], 'description' => $key]);
            $role->permissions()->attach($p->id);
        }
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'), 'status' => 'active',
        ]);
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id, 'campus_id' => $campusId,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    private function sessionFor(User $user): UserSession
    {
        return UserSession::create([
            'user_id' => $user->id,
            'session_id' => 'sess-'.uniqid(),
            'login_token' => 'tok-'.uniqid(),
            'ip' => '127.0.0.1',
            'device_name' => 'Windows',
            'last_activity_at' => now(),
        ]);
    }

    public function test_user_can_revoke_own_session(): void
    {
        $user = $this->makeUser();
        $session = $this->sessionFor($user);

        $this->actingAs($user)
            ->delete(route('security.sessions.destroy', $session))
            ->assertRedirect();

        $this->assertNotNull($session->fresh()->revoked_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.session_revoked']);
    }

    public function test_user_cannot_revoke_foreign_session(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser();
        $foreign = $this->sessionFor($other);

        $this->actingAs($user)
            ->delete(route('security.sessions.destroy', $foreign))
            ->assertForbidden();

        $this->assertNull($foreign->fresh()->revoked_at);
    }

    public function test_revoke_other_sessions_keeps_current(): void
    {
        $user = $this->makeUser();
        $keep = $this->sessionFor($user);
        $drop = $this->sessionFor($user);

        // Simulate the current request's login token.
        $this->actingAs($user)->withSession(['auth.login_token' => $keep->login_token])
            ->delete(route('security.sessions.destroy-others'))
            ->assertRedirect();

        $this->assertNull($keep->fresh()->revoked_at);
        $this->assertNotNull($drop->fresh()->revoked_at);
    }

    public function test_security_page_lists_sessions(): void
    {
        $user = $this->makeUser();
        $this->sessionFor($user);

        $this->actingAs($user)->get(route('security.edit'))
            ->assertOk()
            ->assertSee('Windows');
    }

    private function enrollmentFixture(): array
    {
        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open',
        ]);
        $term = AcademicTerm::create([
            'academic_year_id' => $year->id, 'name' => 'First Term', 'kind' => 'term',
            'starts_on' => '2026-01-05', 'ends_on' => '2026-04-30', 'sequence' => 1,
        ]);
        $student = Student::create([
            'institution_id' => $this->institution->id, 'student_no' => 'STU-1', 'status' => 'active',
        ]);
        // Minimal program/class parents required by enrollment FKs.
        $level = EducationLevel::firstOrCreate(['code' => 'x'], ['name_en' => 'X', 'category' => 'secondary']);
        $program = Program::create([
            'campus_id' => $this->campus->id, 'code' => 'P1', 'education_level_id' => $level->id,
            'name_en' => 'Program', 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $this->campus->id, 'program_id' => $program->id, 'name_en' => 'C1',
            'education_level_id' => $level->id, 'sequence' => 1,
        ]);
        $enrollment = StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campus->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'status' => 'active', 'started_on' => '2026-01-10',
        ]);

        return [$year, $term, $student, $enrollment];
    }

    public function test_invoice_pdf_downloads(): void
    {
        [, , $student, $enrollment] = $this->enrollmentFixture();
        $invoice = Invoice::create([
            'institution_id' => $this->institution->id, 'campus_id' => $this->campus->id,
            'invoice_no' => 'INV-202601-0001', 'student_id' => $student->id,
            'enrollment_id' => $enrollment->id, 'billing_name_snapshot' => 'Test Student',
            'status' => 'issued', 'issue_date' => '2026-01-15', 'due_date' => '2026-02-15',
            'total_poisha' => 150000, 'paid_poisha' => 0, 'balance_poisha' => 150000,
        ]);

        $user = $this->makeUser(['invoices.view'], $this->campus->id);

        $response = $this->actingAs($user)->get(route('admin.invoices.pdf', $invoice));
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    public function test_transcript_pdf_downloads_for_issued_record(): void
    {
        [, $term, , $enrollment] = $this->enrollmentFixture();
        $user = $this->makeUser(['results.view'], $this->campus->id);

        SemesterResult::create([
            'enrollment_id' => $enrollment->id, 'term_id' => $term->id,
            'gpa' => 3.5, 'cgpa' => 3.5, 'credits_earned' => 15, 'standing' => 'good',
        ]);

        $record = TranscriptRecord::create([
            'enrollment_id' => $enrollment->id,
            'document_no' => 'TR-TEST-001',
            'issued_by' => $user->id,
            'issued_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('admin.transcripts.pdf', $record));
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    public function test_bengali_pdf_fonts_register_with_dompdf(): void
    {
        PdfFonts::ensure();

        $families = app('dompdf')->getFontMetrics()->getFontFamilies();
        $this->assertArrayHasKey('noto sans bengali', $families);
        $this->assertArrayHasKey('normal', $families['noto sans bengali']);
        $this->assertArrayHasKey('bold', $families['noto sans bengali']);
    }

    public function test_transcript_pdf_denied_without_permission(): void
    {
        [, , , $enrollment] = $this->enrollmentFixture();
        $record = TranscriptRecord::create([
            'enrollment_id' => $enrollment->id,
            'document_no' => 'TR-TEST-002',
            'issued_by' => null,
            'issued_at' => now(),
        ]);

        $user = $this->makeUser(['campus.view'], $this->campus->id);
        $this->actingAs($user)->get(route('admin.transcripts.pdf', $record))->assertForbidden();
    }
}
