<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\EducationLevel;
use App\Models\Guardian;
use App\Models\Institution;
use App\Models\Program;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentGuardian;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ParentPortalTest extends TestCase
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

    private function makeStudent(User $user, array $fixture): Student
    {
        [$year, $program, $class, $section] = $fixture;
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id' => $user->id, 'student_no' => 'STU-'.uniqid(), 'status' => 'active',
        ]);
        StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campus->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'section_id' => $section->id,
            'status' => 'active', 'started_on' => '2026-01-10',
        ]);

        return $student;
    }

    /** Parent user + Guardian record + verified link to $child. */
    private function linkedParent(Student $child): array
    {
        $parent = $this->makeUser('parent');
        $guardian = Guardian::create([
            'user_id' => $parent->id, 'name' => 'Guardian', 'phone' => '01700000000',
        ]);
        StudentGuardian::create([
            'student_id' => $child->id, 'guardian_id' => $guardian->id,
            'relation' => 'father', 'is_primary' => true, 'verified_at' => now(),
        ]);

        return [$parent, $guardian];
    }

    public function test_parent_role_lands_on_parent_dashboard(): void
    {
        $parent = $this->makeUser('parent');

        $this->actingAs($parent)->get(route('dashboard'))
            ->assertRedirect(route('parent.dashboard'));

        $this->actingAs($parent)->get(route('parent.dashboard'))->assertOk();
    }

    public function test_parent_dashboard_shows_only_verified_children(): void
    {
        $fixture = $this->enrollmentFixture();
        $child = $this->makeStudent($this->makeUser('student'), $fixture);
        [$parent, $guardian] = $this->linkedParent($child);

        // Unverified link must not appear.
        $other = $this->makeStudent($this->makeUser('student'), $fixture);
        StudentGuardian::create([
            'student_id' => $other->id, 'guardian_id' => $guardian->id,
            'relation' => 'uncle', 'verified_at' => null,
        ]);

        $response = $this->actingAs($parent)->get(route('parent.dashboard'));
        $response->assertOk();
        $response->assertSee($child->student_no);
        $response->assertDontSee($other->student_no);

        $this->assertCount(1, $response->viewData('children'));
    }

    public function test_parent_child_show_is_scoped_to_guardian_links(): void
    {
        $fixture = $this->enrollmentFixture();
        $child = $this->makeStudent($this->makeUser('student'), $fixture);
        [$parent] = $this->linkedParent($child);

        $stranger = $this->makeStudent($this->makeUser('student'), $fixture);

        $this->actingAs($parent)->get(route('parent.children.show', $child))
            ->assertOk()
            ->assertSee($child->student_no);

        $this->actingAs($parent)->get(route('parent.children.show', $stranger))
            ->assertNotFound();
    }

    public function test_parent_fees_page_scoped_to_children(): void
    {
        $fixture = $this->enrollmentFixture();
        $child = $this->makeStudent($this->makeUser('student'), $fixture);
        [$parent] = $this->linkedParent($child);

        $stranger = $this->makeStudent($this->makeUser('student'), $fixture);

        foreach ([[$child, 'INV-CHILD'], [$stranger, 'INV-STRANGER']] as [$s, $no]) {
            \App\Models\Invoice::create([
                'institution_id' => $this->institution->id,
                'campus_id' => $this->campus->id,
                'invoice_no' => $no, 'student_id' => $s->id,
                'status' => 'issued', 'issue_date' => '2026-02-01', 'due_date' => '2026-03-01',
                'total_poisha' => 100000, 'paid_poisha' => 0, 'balance_poisha' => 100000,
            ]);
        }

        $response = $this->actingAs($parent)->get(route('parent.fees.index'));
        $response->assertOk();
        $response->assertSee('INV-CHILD');
        $response->assertDontSee('INV-STRANGER');

        $totals = $response->viewData('data')['totals'];
        $this->assertSame(100000, $totals['balance']);
    }

    public function test_parent_notices_index_and_mark_all_read(): void
    {
        $parent = $this->makeUser('parent');

        $notice = \App\Models\Notice::create([
            'institution_id' => $this->institution->id,
            'campus_id' => $this->campus->id,
            'title' => 'PTM next Saturday',
            'body' => 'Parents must attend.',
            'audience' => 'guardians',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
        \App\Models\NoticeRecipient::create([
            'notice_id' => $notice->id, 'user_id' => $parent->id,
        ]);

        $this->actingAs($parent)->get(route('parent.notices.index'))
            ->assertOk()
            ->assertSee('PTM next Saturday');

        $this->actingAs($parent)->post(route('parent.notices.read'))
            ->assertRedirect();

        $this->assertNotNull(
            \App\Models\NoticeRecipient::where('notice_id', $notice->id)
                ->where('user_id', $parent->id)->value('read_at')
        );
    }

    public function test_guardian_can_open_child_invoice_checkout(): void
    {
        $fixture = $this->enrollmentFixture();
        $child = $this->makeStudent($this->makeUser('student'), $fixture);
        [$parent] = $this->linkedParent($child);

        $invoice = \App\Models\Invoice::create([
            'institution_id' => $this->institution->id,
            'campus_id' => $this->campus->id,
            'invoice_no' => 'INV-PAY', 'student_id' => $child->id,
            'status' => 'issued', 'issue_date' => '2026-02-01', 'due_date' => '2026-03-01',
            'total_poisha' => 50000, 'paid_poisha' => 0, 'balance_poisha' => 50000,
        ]);

        // Verified guardian may open checkout for the child's invoice.
        $this->actingAs($parent)->get(route('payments.checkout', $invoice))
            ->assertOk();

        // An unrelated user's invoice stays forbidden.
        $stranger = $this->makeStudent($this->makeUser('student'), $fixture);
        $otherInvoice = \App\Models\Invoice::create([
            'institution_id' => $this->institution->id,
            'campus_id' => $this->campus->id,
            'invoice_no' => 'INV-OTHER', 'student_id' => $stranger->id,
            'status' => 'issued', 'issue_date' => '2026-02-01',
            'total_poisha' => 50000, 'paid_poisha' => 0, 'balance_poisha' => 50000,
        ]);

        $this->actingAs($parent)->get(route('payments.checkout', $otherInvoice))
            ->assertForbidden();
    }

    public function test_user_without_children_sees_empty_state(): void
    {
        $parent = $this->makeUser('parent');

        $this->actingAs($parent)->get(route('parent.dashboard'))
            ->assertOk()
            ->assertSee(__('portal.parent.empty'));
    }
}
