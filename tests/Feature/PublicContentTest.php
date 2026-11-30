<?php

namespace Tests\Feature;

use App\Models\CmsDocument;
use App\Models\CmsFaq;
use App\Models\CmsGallery;
use App\Models\CmsGalleryItem;
use App\Models\CmsMedia;
use App\Models\Institution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicContentTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    protected function setUp(): void
    {
        parent::setUp();
        $this->institution = Institution::create(['name_en' => 'Content Inst', 'status' => 'active']);
    }

    private function publishedFields(array $extra = []): array
    {
        return $extra + [
            'institution_id' => $this->institution->id,
            'status' => 'published',
            'published_at' => now()->subHour(),
        ];
    }

    public function test_faqs_page_renders_published_only_with_schema(): void
    {
        CmsFaq::create($this->publishedFields([
            'question_en' => 'How do I apply?', 'answer_en' => 'Online or in person.',
            'scope_type' => 'admissions', 'is_visible' => true, 'sort_order' => 1,
        ]));
        CmsFaq::create($this->publishedFields([
            'question_en' => 'Draft question', 'answer_en' => 'Hidden.',
            'status' => 'draft', 'is_visible' => true,
        ]));

        $this->get('/faqs')->assertOk()
            ->assertSee('How do I apply?')
            ->assertDontSee('Draft question')
            ->assertSee('FAQPage', false);
    }

    public function test_gallery_index_and_show(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('media/pic.jpg', 'fake-image');

        $media = CmsMedia::create([
            'institution_id' => $this->institution->id,
            'kind' => 'image', 'disk' => 'public', 'path' => 'media/pic.jpg',
            'original_name' => 'pic.jpg', 'mime_type' => 'image/jpeg',
            'size_bytes' => 10, 'visibility' => 'public',
        ]);

        $gallery = CmsGallery::create([
            'institution_id' => $this->institution->id,
            'title_en' => 'Convocation 2026', 'slug' => 'convocation-2026',
        ]);
        CmsGalleryItem::create([
            'gallery_id' => $gallery->id, 'media_id' => $media->id,
            'caption_en' => 'Graduates', 'sort_order' => 1,
        ]);

        $this->get('/gallery')->assertOk()->assertSee('Convocation 2026');
        $this->get('/gallery/convocation-2026')->assertOk()->assertSee('Graduates');
    }

    public function test_deleted_gallery_not_public(): void
    {
        $gallery = CmsGallery::create([
            'institution_id' => $this->institution->id,
            'title_en' => 'Removed Gallery', 'slug' => 'removed-gallery',
        ]);
        $gallery->delete();

        $this->get('/gallery/removed-gallery')->assertNotFound();
    }

    public function test_resources_download(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('documents/prospectus.pdf', 'pdf-content');

        $doc = CmsDocument::create($this->publishedFields([
            'title_en' => 'Prospectus 2026', 'slug' => 'prospectus-2026',
            'category' => 'prospectus', 'file_path' => 'documents/prospectus.pdf',
            'file_name' => 'prospectus.pdf', 'mime_type' => 'application/pdf',
        ]));

        $this->get('/resources')->assertOk()->assertSee('Prospectus 2026');
        $this->get('/resources/prospectus-2026/download')
            ->assertOk()
            ->assertHeader('content-disposition');
        $this->assertSame(1, $doc->fresh()->download_count);
    }

    public function test_draft_document_not_downloadable(): void
    {
        $doc = CmsDocument::create([
            'institution_id' => $this->institution->id,
            'title_en' => 'Internal Memo', 'slug' => 'internal-memo',
            'category' => 'internal', 'file_path' => 'documents/x.pdf',
            'status' => 'draft',
        ]);

        $this->get('/resources/internal-memo/download')->assertNotFound();
    }
}
