<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Campus;
use App\Models\ContactMessage;
use App\Models\Institution;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campus;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create([
            'name_en' => 'Test University', 'name_bn' => 'টেস্ট বিশ্ববিদ্যালয়',
            'eiin' => '123456', 'status' => 'active',
        ]);
        $this->campus = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'MAIN',
            'name_en' => 'Main Campus', 'name_bn' => 'মূল ক্যাম্পাস',
            'address' => 'Dhaka', 'phone' => '02-1234567', 'status' => 'active',
        ]);
    }

    public function test_home_page_renders_for_guests(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Test University')
            ->assertSee('টেস্ট বিশ্ববিদ্যালয়')
            ->assertSee('Main Campus');
    }

    public function test_programs_index_and_show(): void
    {
        $program = Program::create([
            'campus_id' => $this->campus->id,
            'education_level_id' => \App\Models\EducationLevel::create([
                'code' => 'ug', 'name_en' => 'Undergraduate', 'category' => 'undergraduate',
            ])->id,
            'code' => 'BSC-CS', 'name_en' => 'BSc in Computer Science', 'status' => 'active',
        ]);

        $this->get('/programs')->assertOk()->assertSee('BSc in Computer Science');
        $this->get('/programs/'.$program->slug)
            ->assertOk()
            ->assertSee('BSc in Computer Science')
            ->assertSee('BSC-CS');
        // ULID fallback still resolves for legacy links.
        $this->get('/programs/'.$program->id)->assertOk();
    }

    public function test_programs_index_filters_by_level_campus_and_search(): void
    {
        $levelA = \App\Models\EducationLevel::create(['code' => 'ug', 'name_en' => 'Undergraduate', 'category' => 'undergraduate']);
        $levelB = \App\Models\EducationLevel::create(['code' => 'pg', 'name_en' => 'Postgraduate', 'category' => 'postgraduate']);

        $make = fn (string $code, string $name, $level) => Program::create([
            'campus_id' => $this->campus->id,
            'education_level_id' => $level->id,
            'code' => $code, 'name_en' => $name, 'status' => 'active',
        ]);

        $make('UG-1', 'BSc Computer Science', $levelA);
        $pg = $make('PG-1', 'MSc Computer Science', $levelB);

        // Level filter.
        $this->get('/programs?level='.$levelA->id)
            ->assertOk()->assertSee('BSc Computer Science')->assertDontSee('MSc Computer Science');
        $this->get('/programs?level='.$levelB->id)
            ->assertOk()->assertSee('MSc Computer Science')->assertDontSee('BSc Computer Science');

        // Campus filter.
        $this->get('/programs?campus='.$this->campus->id)->assertOk()->assertSee('MSc Computer Science');

        // Search filter.
        $this->get('/programs?q=MSc')->assertOk()->assertSee('MSc Computer Science')->assertDontSee('BSc Computer Science');
        $this->get('/programs?q=PG-1')->assertOk()->assertSee('MSc Computer Science');

        // Pagination keeps filters.
        $this->get('/programs?level='.$levelB->id.'&page=1')->assertOk();
        $this->assertNotNull($pg);
    }

    public function test_program_slug_is_generated(): void
    {
        $program = Program::create([
            'campus_id' => $this->campus->id,
            'education_level_id' => \App\Models\EducationLevel::create([
                'code' => 'ug2', 'name_en' => 'Undergraduate', 'category' => 'undergraduate',
            ])->id,
            'code' => 'BSC-CS2', 'name_en' => 'BSc Computer Science & IT', 'status' => 'active',
        ]);

        $this->assertSame('bsc-computer-science-it', $program->slug);
    }

    public function test_campus_detail_page(): void
    {
        $this->get('/campuses')->assertOk()->assertSee('Main Campus');
        $this->get('/campuses/'.$this->campus->slug)
            ->assertOk()
            ->assertSee('Main Campus')
            ->assertSee('Dhaka');
        $this->get('/campuses/'.$this->campus->id)->assertOk();
    }

    public function test_access_center_page_renders(): void
    {
        $this->get('/access')
            ->assertOk()
            ->assertSee('Access Center')
            ->assertSee(route('login'), false)
            ->assertSee(route('password.request'), false);

        // Bangla locale renders translated content.
        $this->get('/locale/bn');
        $this->get('/access')->assertOk()->assertSee('অ্যাক্সেস সেন্টার');
    }

    public function test_locale_switching(): void
    {
        $this->get('/locale/bn')->assertRedirect();
        $this->assertEquals('bn', session('locale'));

        $this->get('/')->assertOk()->assertSee('হোম');

        $this->get('/locale/en');
        $this->get('/')->assertOk()->assertSee('Home');
    }

    public function test_invalid_locale_rejected(): void
    {
        $this->get('/locale/fr')->assertNotFound();
    }

    public function test_inactive_program_returns_404(): void
    {
        $program = Program::create([
            'campus_id' => $this->campus->id,
            'education_level_id' => \App\Models\EducationLevel::create([
                'code' => 'ug', 'name_en' => 'Undergraduate', 'category' => 'undergraduate',
            ])->id,
            'code' => 'OLD', 'name_en' => 'Old Program', 'status' => 'inactive',
        ]);

        $this->get('/programs/'.$program->id)->assertNotFound();
    }

    public function test_announcements_only_show_published(): void
    {
        $published = Announcement::create([
            'institution_id' => $this->institution->id,
            'type' => 'notice', 'title' => 'Published Notice',
            'body' => 'Body text', 'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
        Announcement::create([
            'institution_id' => $this->institution->id,
            'type' => 'notice', 'title' => 'Draft Notice',
            'body' => 'Hidden', 'status' => 'draft',
        ]);
        Announcement::create([
            'institution_id' => $this->institution->id,
            'type' => 'notice', 'title' => 'Future Notice',
            'body' => 'Hidden', 'status' => 'published',
            'published_at' => now()->addDay(),
        ]);

        $this->get('/announcements')
            ->assertOk()
            ->assertSee('Published Notice')
            ->assertDontSee('Draft Notice')
            ->assertDontSee('Future Notice');

        $this->get('/announcements/'.$published->id)->assertOk()->assertSee('Body text');
    }

    public function test_announcements_filter_by_type_and_search(): void
    {
        $mk = fn (string $type, string $title, $at) => Announcement::create([
            'institution_id' => $this->institution->id,
            'type' => $type, 'title' => $title, 'body' => 'Body',
            'status' => 'published', 'published_at' => $at,
        ]);
        // News is newest so the layout ticker doesn't leak the notice title.
        $mk('notice', 'Exam Schedule Published', now()->subDays(2));
        $mk('news', 'Sports Day Winner', now()->subHour());

        $this->get('/announcements?type=news')->assertOk()
            ->assertSee('Sports Day Winner')->assertDontSee('Exam Schedule Published');
        $this->get('/announcements?q=Sports')->assertOk()
            ->assertSee('Sports Day Winner')->assertDontSee('Exam Schedule Published');
    }

    public function test_contact_form_stores_message(): void
    {
        $this->post('/contact', [
            'name' => 'Parent One', 'phone' => '01700000000',
            'email' => 'parent@example.com', 'subject' => 'Admission query',
            'message' => 'Please share admission details.',
        ])->assertRedirect(route('public.contact'));

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Parent One', 'subject' => 'Admission query',
            'institution_id' => $this->institution->id,
        ]);
    }

    public function test_contact_form_validates(): void
    {
        $this->post('/contact', ['name' => ''])->assertSessionHasErrors(['name', 'subject', 'message']);
    }
}
