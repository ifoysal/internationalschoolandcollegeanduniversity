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
        $this->get('/programs/'.$program->id)
            ->assertOk()
            ->assertSee('BSc in Computer Science')
            ->assertSee('BSC-CS');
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
