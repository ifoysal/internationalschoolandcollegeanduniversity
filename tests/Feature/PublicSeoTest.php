<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Institution;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_returns_xml_with_public_urls(): void
    {
        $institution = Institution::create(['name_en' => 'SEO Inst', 'status' => 'active']);
        $campus = Campus::create([
            'institution_id' => $institution->id, 'code' => 'MAIN',
            'name_en' => 'Main', 'status' => 'active',
        ]);
        $level = \App\Models\EducationLevel::create(['code' => 'ug', 'name_en' => 'UG', 'category' => 'university']);
        $program = Program::create([
            'campus_id' => $campus->id, 'education_level_id' => $level->id,
            'code' => 'BBA', 'name_en' => 'BBA', 'status' => 'active',
        ]);

        $response = $this->get('/sitemap.xml')->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = $response->getContent();
        $this->assertStringContainsString('<urlset', $xml);
        $this->assertStringContainsString(route('public.home'), $xml);
        $this->assertStringContainsString(route('public.programs.show', $program), $xml);
        $this->assertStringContainsString(route('public.campuses.show', $campus), $xml);
        $this->assertStringContainsString(route('public.admissions.inquire'), $xml);
    }

    public function test_sitemap_excludes_draft_content(): void
    {
        \App\Models\CmsPage::create([
            'institution_id' => Institution::create(['name_en' => 'I', 'status' => 'active'])->id,
            'type' => 'page', 'title_en' => 'Draft Page', 'body_en' => 'x', 'status' => 'draft',
        ]);

        $this->get('/sitemap.xml')->assertOk()
            ->assertDontSee('draft-page');
    }

    public function test_homepage_emits_structured_data(): void
    {
        Institution::create(['name_en' => 'JSONLD Inst', 'status' => 'active']);

        $this->get('/')->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('EducationalOrganization', false)
            ->assertSee('WebSite', false);
    }

    public function test_program_page_emits_course_schema(): void
    {
        $institution = Institution::create(['name_en' => 'I', 'status' => 'active']);
        $campus = Campus::create([
            'institution_id' => $institution->id, 'code' => 'C',
            'name_en' => 'Campus', 'status' => 'active',
        ]);
        $level = \App\Models\EducationLevel::create(['code' => 'ug', 'name_en' => 'UG', 'category' => 'university']);
        $program = Program::create([
            'campus_id' => $campus->id, 'education_level_id' => $level->id,
            'code' => 'ENG', 'name_en' => 'Engineering', 'status' => 'active',
        ]);

        $this->get('/programs/'.$program->slug)->assertOk()
            ->assertSee('"@type":"Course"', false);
    }

    public function test_robots_txt_is_dynamic_and_disallows_private_areas(): void
    {
        $response = $this->get('/robots.txt')->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

        $body = $response->getContent();
        $this->assertStringContainsString('Disallow: /admin', $body);
        $this->assertStringContainsString('Disallow: /login', $body);
        $this->assertStringContainsString('Sitemap: '.rtrim(config('app.url'), '/').'/sitemap.xml', $body);
    }

    public function test_pages_have_meta_description_and_canonical(): void
    {
        $this->get('/programs')->assertOk()
            ->assertSee('name="description"', false)
            ->assertSee('rel="canonical"', false);
    }
}
