<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\AdmissionCircular;
use App\Models\AdmissionSession;
use App\Models\Campus;
use App\Models\EducationLevel;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Program;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAdmissionTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campusA;

    private Campus $campusB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name_en' => 'Test Inst', 'status' => 'active']);
        $this->campusA = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'A',
            'name_en' => 'Campus A', 'type' => 'mixed', 'status' => 'active',
        ]);
        $this->campusB = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'B',
            'name_en' => 'Campus B', 'type' => 'mixed', 'status' => 'active',
        ]);
    }

    private function userWithPermissions(array $permissionKeys, ?string $scopedCampusId = null): User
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
            'campus_id' => $scopedCampusId,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    private function makeContext(string $campus = 'A'): array
    {
        $campusModel = $campus === 'A' ? $this->campusA : $this->campusB;
        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        $level = EducationLevel::create(['code' => 'sec', 'name_en' => 'Secondary', 'category' => 'secondary']);
        $program = Program::create([
            'campus_id' => $campusModel->id, 'education_level_id' => $level->id,
            'code' => 'HSC', 'name_en' => 'HSC', 'status' => 'active',
        ]);
        $session = AdmissionSession::create([
            'academic_year_id' => $year->id, 'campus_id' => $campusModel->id,
            'name' => 'Admission 2026', 'status' => 'open',
        ]);
        $circular = AdmissionCircular::create([
            'session_id' => $session->id, 'program_id' => $program->id,
            'seats' => 30, 'fee_poisha' => 1500000, 'status' => 'open',
        ]);

        return compact('year', 'level', 'program', 'session', 'circular', 'campusModel');
    }

    public function test_session_store_and_show_with_circular(): void
    {
        $user = $this->userWithPermissions(['admissions.view', 'admissions.manage'], $this->campusA->id);
        ['year' => $year, 'campusModel' => $campus, 'program' => $program, 'session' => $session] = $this->makeContext();

        $this->actingAs($user)->post('/admin/admission-sessions', [
            'academic_year_id' => $year->id, 'campus_id' => $campus->id,
            'name' => 'Admission 2027', 'status' => 'draft',
            'opens_on' => '2026-06-01', 'closes_on' => '2026-07-31',
        ])->assertRedirect();

        $new = AdmissionSession::where('name', 'Admission 2027')->firstOrFail();
        $this->assertSame('draft', $new->status);

        $this->actingAs($user)->post("/admin/admission-sessions/{$new->id}/circulars", [
            'program_id' => $program->id, 'seats' => 50, 'fee_poisha' => 2000000, 'status' => 'open',
        ])->assertRedirect();

        $this->assertSame(1, $new->circulars()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'admission_circular.create']);
    }

    public function test_scoped_user_cannot_see_other_campus_session(): void
    {
        $this->makeContext('B');
        $user = $this->userWithPermissions(['admissions.view'], $this->campusA->id);

        $this->actingAs($user)->get('/admin/admission-sessions')->assertOk();
        $this->actingAs($user)->get('/admin/admission-applications')->assertOk();
    }

    public function test_unscoped_session_store_denied_for_scoped_user(): void
    {
        $user = $this->userWithPermissions(['admissions.manage'], $this->campusA->id);
        ['year' => $year] = $this->makeContext('B');

        $this->actingAs($user)->post('/admin/admission-sessions', [
            'academic_year_id' => $year->id, 'campus_id' => $this->campusB->id,
            'name' => 'Nope', 'status' => 'draft',
        ])->assertForbidden();
    }

    public function test_application_store_assigns_reference_and_open_circular(): void
    {
        $user = $this->userWithPermissions(['admissions.view', 'admissions.manage'], $this->campusA->id);
        ['circular' => $circular, 'session' => $session] = $this->makeContext();

        $this->actingAs($user)->post('/admin/admission-applications', [
            'circular_id' => $circular->id,
            'applicant_name' => 'Nusrat Jahan', 'applicant_dob' => '2012-03-15',
            'guardian_name' => 'Salma Khatun', 'guardian_phone' => '01811000000',
        ])->assertRedirect();

        $app = AdmissionApplication::firstOrFail();
        $this->assertSame($session->id, $app->session_id);
        $this->assertSame($circular->id, $app->circular_id);
        $this->assertSame('submitted', $app->status);
        $this->assertSame(26, strlen($app->reference));
    }

    public function test_application_rejects_closed_circular(): void
    {
        $user = $this->userWithPermissions(['admissions.manage'], $this->campusA->id);
        ['circular' => $circular] = $this->makeContext();
        $circular->update(['status' => 'closed']);

        $this->actingAs($user)->post('/admin/admission-applications', [
            'circular_id' => $circular->id,
            'applicant_name' => 'Test', 'guardian_phone' => '01000000000',
        ])->assertStatus(422);
    }

    public function test_review_and_status_workflow(): void
    {
        $user = $this->userWithPermissions(['admissions.view', 'admissions.manage'], $this->campusA->id);
        ['circular' => $circular] = $this->makeContext();
        $app = AdmissionApplication::create([
            'reference' => (string) \Illuminate\Support\Str::ulid(),
            'session_id' => $circular->session_id, 'circular_id' => $circular->id,
            'applicant_name' => 'App One', 'guardian_phone' => '01700000000', 'status' => 'submitted',
        ]);

        $this->actingAs($user)->post("/admin/admission-applications/{$app->id}/reviews", [
            'decision' => 'shortlisted', 'note' => 'Meets criteria',
        ])->assertRedirect();

        $this->actingAs($user)->post("/admin/admission-applications/{$app->id}/status", [
            'status' => 'approved',
        ])->assertRedirect();

        $this->assertSame('approved', $app->fresh()->status);
        $this->assertSame(1, $app->reviews()->count());
        $this->assertSame($user->id, $app->reviews()->first()->reviewer_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admission_review.create']);
    }

    private function makeApplication(AdmissionCircular $circular): AdmissionApplication
    {
        return AdmissionApplication::create([
            'reference' => (string) \Illuminate\Support\Str::ulid(),
            'session_id' => $circular->session_id, 'circular_id' => $circular->id,
            'applicant_name' => 'Pipeline App', 'applicant_dob' => '2011-01-01',
            'guardian_name' => 'Guard Parent', 'guardian_phone' => '01600000000',
            'status' => 'submitted',
        ]);
    }

    public function test_test_schedule_and_result(): void
    {
        $user = $this->userWithPermissions(['admissions.view', 'admissions.manage'], $this->campusA->id);
        ['session' => $session, 'circular' => $circular] = $this->makeContext();
        $app = $this->makeApplication($circular);

        $this->actingAs($user)->post("/admin/admission-sessions/{$session->id}/test-schedules", [
            'name' => 'Written test', 'test_date' => '2026-06-10', 'starts_at' => '10:00', 'max_marks' => 100,
        ])->assertRedirect();

        $schedule = $session->testSchedules()->firstOrFail();

        $this->actingAs($user)->post("/admin/admission-applications/{$app->id}/test-results", [
            'schedule_id' => $schedule->id, 'marks' => 82.5, 'result' => 'pass',
        ])->assertRedirect();

        $this->assertSame('82.50', $app->testResults()->first()->marks);

        // Upsert: second save updates same row.
        $this->actingAs($user)->post("/admin/admission-applications/{$app->id}/test-results", [
            'schedule_id' => $schedule->id, 'marks' => 90, 'result' => 'pass',
        ]);
        $this->assertSame(1, $app->testResults()->count());
        $this->assertSame('90.00', $app->testResults()->first()->marks);
    }

    public function test_interview_offer_waitlist(): void
    {
        $user = $this->userWithPermissions(['admissions.view', 'admissions.manage'], $this->campusA->id);
        ['circular' => $circular] = $this->makeContext();
        $app = $this->makeApplication($circular);

        $this->actingAs($user)->post("/admin/admission-applications/{$app->id}/interviews", [
            'panel' => 'Panel A', 'score' => 8.5, 'notes' => 'Good',
        ])->assertRedirect();
        $this->assertSame(1, $app->interviews()->count());

        $this->actingAs($user)->post("/admin/admission-applications/{$app->id}/offers", [
            'expires_at' => '2026-08-01',
        ])->assertRedirect();
        $offer = $app->offers()->firstOrFail();
        $this->assertSame('offered', $app->fresh()->status);

        $this->actingAs($user)->post("/admin/admission-applications/{$app->id}/offers/{$offer->id}/respond", [
            'response' => 'accepted',
        ])->assertRedirect();
        $this->assertSame('approved', $app->fresh()->status);
        $this->assertSame('accepted', $offer->fresh()->status);
        $this->assertNotNull($offer->fresh()->responded_at);

        $this->actingAs($user)->post("/admin/admission-applications/{$app->id}/waitlist", [
            'position' => 3,
        ])->assertRedirect();
        $this->assertSame('waitlisted', $app->fresh()->status);
        $this->assertSame(3, $app->waitlistEntries()->first()->position);
    }

    public function test_convert_to_student_creates_records(): void
    {
        $user = $this->userWithPermissions(['admissions.view', 'admissions.manage'], $this->campusA->id);
        ['circular' => $circular] = $this->makeContext();
        $app = $this->makeApplication($circular);

        $this->actingAs($user)->post("/admin/admission-applications/{$app->id}/convert", [
            'student_no' => 'STU-001', 'admitted_on' => '2026-07-01', 'guardian_relation' => 'father',
        ])->assertRedirect();

        $app->refresh();
        $this->assertSame('enrolled', $app->status);
        $student = $app->student;
        $this->assertNotNull($student);
        $this->assertSame('STU-001', $student->student_no);
        $this->assertSame('active', $student->status);
        $this->assertSame('Pipeline App', $student->profile->name_en);
        $this->assertSame('2011-01-01', $student->profile->dob->format('Y-m-d'));
        $this->assertSame(1, $student->statusHistories()->count());
        $this->assertSame(1, $student->guardianLinks()->count());
        $this->assertSame('Guard Parent', $student->guardians()->first()->name);
    }

    public function test_convert_rejects_duplicate_student_no(): void
    {
        $user = $this->userWithPermissions(['admissions.manage'], $this->campusA->id);
        ['circular' => $circular] = $this->makeContext();
        $app = $this->makeApplication($circular);
        \App\Models\Student::create([
            'institution_id' => $this->institution->id, 'student_no' => 'TAKEN', 'status' => 'active',
        ]);

        $this->actingAs($user)->post("/admin/admission-applications/{$app->id}/convert", [
            'student_no' => 'TAKEN',
        ])->assertSessionHasErrors('student_no');

        $this->assertNull($app->fresh()->student_id);
    }

    public function test_merit_list_generate_ranks_by_score(): void
    {
        $user = $this->userWithPermissions(['admissions.view', 'admissions.manage'], $this->campusA->id);
        ['session' => $session, 'circular' => $circular] = $this->makeContext();

        $low = $this->makeApplication($circular);
        $high = $this->makeApplication($circular);
        $rejected = $this->makeApplication($circular);
        $rejected->update(['status' => 'rejected']);

        $schedule = $session->testSchedules()->create([
            'name' => 'T', 'test_date' => '2026-06-01', 'max_marks' => 100,
        ]);
        $low->testResults()->create(['schedule_id' => $schedule->id, 'marks' => 40]);
        $high->testResults()->create(['schedule_id' => $schedule->id, 'marks' => 90]);
        $high->interviews()->create(['score' => 9, 'interviewed_at' => now()]);
        $rejected->testResults()->create(['schedule_id' => $schedule->id, 'marks' => 100]);

        $this->actingAs($user)->post("/admin/admission-sessions/{$session->id}/merit-lists", [
            'name' => 'Final merit',
        ])->assertRedirect();

        $list = $session->meritLists()->firstOrFail();
        $this->actingAs($user)->post("/admin/admission-sessions/{$session->id}/merit-lists/{$list->id}/generate")
            ->assertRedirect();

        $items = $list->items()->orderBy('rank')->get();
        $this->assertCount(2, $items); // rejected excluded
        $this->assertSame($high->id, $items[0]->application_id);
        $this->assertSame(1, $items[0]->rank);
        $this->assertSame($low->id, $items[1]->application_id);
        $this->assertSame('published', $list->fresh()->status);
    }
}
