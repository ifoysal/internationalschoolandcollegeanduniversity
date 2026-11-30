<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\CampusVisitRequest;
use App\Models\Institution;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicInquiryTest extends TestCase
{
    use RefreshDatabase;

    private function setupCatalog(): array
    {
        $institution = Institution::create(['name_en' => 'Test Inst', 'status' => 'active']);
        $campus = Campus::create([
            'institution_id' => $institution->id, 'code' => 'MAIN',
            'name_en' => 'Main Campus', 'status' => 'active',
        ]);
        $level = \App\Models\EducationLevel::create(['code' => 'ug', 'name_en' => 'Undergraduate', 'category' => 'university']);
        $program = Program::create([
            'campus_id' => $campus->id, 'education_level_id' => $level->id,
            'code' => 'BBA', 'name_en' => 'BBA', 'status' => 'active',
        ]);

        return [$institution, $campus, $program];
    }

    public function test_inquiry_form_renders_and_submits(): void
    {
        [$institution, $campus, $program] = $this->setupCatalog();

        $this->get('/admissions/inquire?program='.$program->slug)->assertOk()->assertSee('Request Information');

        $this->post('/admissions/inquire', [
            'name' => 'Karim Uddin',
            'phone' => '01712345678',
            'email' => 'karim@example.com',
            'program_id' => $program->id,
            'campus_id' => $campus->id,
            'message' => 'Please call me back.',
        ])->assertRedirect(route('public.admissions.inquire'));

        $this->assertDatabaseHas('admission_inquiries', [
            'name' => 'Karim Uddin',
            'phone' => '01712345678',
            'program_id' => $program->id,
            'campus_id' => $campus->id,
            'status' => 'new',
            'source' => 'website',
        ]);
    }

    public function test_inquiry_validation(): void
    {
        $this->setupCatalog();

        $this->post('/admissions/inquire', [
            'name' => '', 'phone' => '',
        ])->assertSessionHasErrors(['name', 'phone']);

        $this->assertDatabaseCount('admission_inquiries', 0);
    }

    public function test_honeypot_silently_drops_spam(): void
    {
        $this->setupCatalog();

        $this->post('/admissions/inquire', [
            'name' => 'Bot', 'phone' => '000', 'website' => 'spammy',
        ])->assertRedirect();

        $this->assertDatabaseCount('admission_inquiries', 0);
    }

    public function test_campus_visit_request(): void
    {
        [$institution, $campus] = $this->setupCatalog();

        $this->get('/admissions/visit?campus='.$campus->slug)->assertOk()->assertSee('Campus Visit');

        $this->post('/admissions/visit', [
            'name' => 'Visitor',
            'phone' => '01811111111',
            'campus_id' => $campus->id,
            'preferred_date' => now()->addDays(3)->toDateString(),
            'preferred_time' => '10:00 AM',
            'party_size' => 2,
        ])->assertRedirect(route('public.admissions.visit'));

        $this->assertDatabaseHas('campus_visit_requests', [
            'name' => 'Visitor',
            'campus_id' => $campus->id,
            'status' => 'new',
            'party_size' => 2,
        ]);
    }

    public function test_visit_rejects_past_date(): void
    {
        [$institution, $campus] = $this->setupCatalog();

        $this->post('/admissions/visit', [
            'name' => 'Visitor', 'phone' => '01811111111',
            'campus_id' => $campus->id,
            'preferred_date' => now()->subDay()->toDateString(),
        ])->assertSessionHasErrors('preferred_date');
    }

    public function test_admin_can_view_and_update_inquiry(): void
    {
        [$institution, $campus, $program] = $this->setupCatalog();

        $inquiry = \App\Models\AdmissionInquiry::create([
            'institution_id' => $institution->id,
            'name' => 'Test Parent', 'phone' => '01900000000',
            'program_id' => $program->id, 'status' => 'new',
        ]);

        $admin = $this->userWithPermissions(['website.inquiries.view', 'website.inquiries.update']);

        $this->actingAs($admin)->get('/admin/inquiries')->assertOk()->assertSee('Test Parent');
        $this->actingAs($admin)->get('/admin/inquiries/'.$inquiry->id)->assertOk();
        $this->actingAs($admin)->put('/admin/inquiries/'.$inquiry->id, [
            'status' => 'contacted', 'admin_notes' => 'Called, interested.',
        ])->assertRedirect();

        $this->assertSame('contacted', $inquiry->fresh()->status);
        $this->assertNotNull($inquiry->fresh()->last_contacted_at);
    }

    public function test_inquiry_can_be_converted_to_application(): void
    {
        [$institution, $campus, $program] = $this->setupCatalog();

        $year = \App\Models\AcademicYear::create([
            'institution_id' => $institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        $session = \App\Models\AdmissionSession::create([
            'academic_year_id' => $year->id, 'campus_id' => $campus->id,
            'name' => 'Admission 2026', 'status' => 'open',
        ]);
        $circular = \App\Models\AdmissionCircular::create([
            'session_id' => $session->id, 'program_id' => $program->id,
            'seats' => 30, 'status' => 'open',
        ]);

        $inquiry = \App\Models\AdmissionInquiry::create([
            'institution_id' => $institution->id,
            'name' => 'Karim Uddin', 'phone' => '01712345678',
            'guardian_name' => 'Father', 'program_id' => $program->id,
            'campus_id' => $campus->id, 'status' => 'qualified',
        ]);

        $admin = $this->userWithPermissions(['website.inquiries.view', 'admissions.manage']);

        $this->actingAs($admin)->post("/admin/inquiries/{$inquiry->id}/convert", [
            'circular_id' => $circular->id,
        ])->assertRedirect();

        $inquiry->refresh();
        $this->assertSame('converted', $inquiry->status);
        $this->assertNotNull($inquiry->admission_application_id);

        $application = \App\Models\AdmissionApplication::findOrFail($inquiry->admission_application_id);
        $this->assertSame('Karim Uddin', $application->applicant_name);
        $this->assertSame('01712345678', $application->guardian_phone);
        $this->assertSame('submitted', $application->status);
        $this->assertSame($circular->id, $application->circular_id);

        // Second conversion is blocked.
        $this->actingAs($admin)->post("/admin/inquiries/{$inquiry->id}/convert", [
            'circular_id' => $circular->id,
        ])->assertStatus(422);
    }

    public function test_convert_requires_admissions_permission(): void
    {
        [$institution] = $this->setupCatalog();
        $inquiry = \App\Models\AdmissionInquiry::create([
            'institution_id' => $institution->id,
            'name' => 'X', 'phone' => '1', 'status' => 'new',
        ]);
        $user = $this->userWithPermissions(['website.inquiries.view', 'website.inquiries.update']);

        $this->actingAs($user)->post("/admin/inquiries/{$inquiry->id}/convert", [
            'circular_id' => \Illuminate\Support\Str::ulid(),
        ])->assertForbidden();
    }

    public function test_admin_requires_permission_for_inquiries(): void
    {
        $user = $this->userWithPermissions([]);

        $this->actingAs($user)->get('/admin/inquiries')->assertForbidden();
        $this->actingAs($user)->get('/admin/visit-requests')->assertForbidden();
    }

    private function userWithPermissions(array $keys): \App\Models\User
    {
        $role = \App\Models\Role::create([
            'institution_id' => null, 'key' => 'inq_'.uniqid(),
            'name' => 'Role', 'is_system' => false,
        ]);
        foreach ($keys as $key) {
            $permission = \App\Models\Permission::firstOrCreate(
                ['key' => $key],
                ['module' => explode('.', $key)[0], 'description' => $key],
            );
            $role->permissions()->attach($permission->id);
        }
        $user = \App\Models\User::factory()->create([
            'institution_id' => Institution::first()?->id,
            'password' => \Illuminate\Support\Facades\Hash::make('secret-password'),
            'must_change_password' => false,
        ]);
        \App\Models\UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }
}
