<?php

namespace Tests\Feature;

use App\Models\CmsDocument;
use App\Models\CmsFaq;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCmsContentTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    protected function setUp(): void
    {
        parent::setUp();
        $this->institution = Institution::create(['name_en' => 'I', 'status' => 'active']);
    }

    public function test_faq_admin_crud(): void
    {
        $admin = $this->userWithPermissions(['website.manage']);

        $this->actingAs($admin)->post('/admin/faqs', [
            'question_en' => 'What is the fee?', 'answer_en' => 'See prospectus.',
            'status' => 'published', 'is_visible' => '1',
        ])->assertRedirect(route('admin.faqs.index'));

        $faq = CmsFaq::firstOrFail();
        $this->get('/faqs')->assertOk()->assertSee('What is the fee?');

        $this->actingAs($admin)->put('/admin/faqs/'.$faq->id, [
            'question_en' => 'Updated?', 'answer_en' => 'Yes.', 'status' => 'archived',
        ])->assertRedirect();
        $this->assertSame('archived', $faq->fresh()->status);

        $this->actingAs($admin)->delete('/admin/faqs/'.$faq->id)->assertRedirect();
        $this->assertSoftDeleted('cms_faqs', ['id' => $faq->id]);
    }

    public function test_document_admin_upload_and_public_download(): void
    {
        Storage::fake('public');
        $admin = $this->userWithPermissions(['website.manage']);

        $this->actingAs($admin)->post('/admin/documents', [
            'title_en' => 'Prospectus', 'category' => 'prospectus',
            'file' => UploadedFile::fake()->create('prospectus.pdf', 100, 'application/pdf'),
            'status' => 'published', 'published_at' => now()->format('Y-m-d H:i'),
        ])->assertRedirect(route('admin.documents.index'));

        $doc = CmsDocument::firstOrFail();
        $this->assertNotNull($doc->file_path);
        Storage::disk('public')->assertExists($doc->file_path);

        $this->get('/resources')->assertOk()->assertSee('Prospectus');
        $this->get('/resources/'.$doc->slug.'/download')->assertOk();
    }

    public function test_document_requires_file_on_create(): void
    {
        $admin = $this->userWithPermissions(['website.manage']);

        $this->actingAs($admin)->post('/admin/documents', [
            'title_en' => 'No File', 'status' => 'draft',
        ])->assertSessionHasErrors('file');
    }

    public function test_faq_requires_permission(): void
    {
        $user = $this->userWithPermissions([]);
        $this->actingAs($user)->get('/admin/faqs')->assertForbidden();
        $this->actingAs($user)->get('/admin/documents')->assertForbidden();
    }

    public function test_testimonial_and_leadership_admin_and_public_render(): void
    {
        $admin = $this->userWithPermissions(['website.manage']);

        $this->actingAs($admin)->post('/admin/testimonials', [
            'person_name' => 'Parent One', 'role' => 'Parent',
            'quote_en' => 'Great school.', 'status' => 'published',
            'published_at' => now()->format('Y-m-d H:i'),
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/leadership', [
            'person_name' => 'Principal Sir', 'designation_en' => 'Principal',
            'message_en' => 'Welcome message.', 'page_slug' => 'about',
            'status' => 'published', 'published_at' => now()->format('Y-m-d H:i'),
        ])->assertRedirect();

        // Homepage testimonials section renders published quotes.
        \App\Models\CmsHomepageSection::create([
            'institution_id' => $this->institution->id,
            'type' => 'testimonials', 'title_en' => 'What Parents Say',
            'is_visible' => true, 'sort_order' => 1,
        ]);

        $this->get('/')->assertOk()->assertSee('Great school.')->assertSee('What Parents Say');
        $this->get('/about')->assertOk()->assertSee('Principal Sir')->assertSee('Welcome message.');
    }

    public function test_banner_and_gallery_admin(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::disk('public')->put('media/p.jpg', 'img');
        $admin = $this->userWithPermissions(['website.manage']);

        $media = \App\Models\CmsMedia::create([
            'institution_id' => $this->institution->id, 'kind' => 'image',
            'disk' => 'public', 'path' => 'media/p.jpg', 'mime_type' => 'image/jpeg',
        ]);

        $this->actingAs($admin)->post('/admin/banners', [
            'placement' => 'home_top', 'title_en' => 'Admission Open',
            'is_visible' => '1',
        ])->assertRedirect();
        $this->assertDatabaseHas('cms_banners', ['title_en' => 'Admission Open']);

        // javascript: URLs rejected.
        $this->actingAs($admin)->post('/admin/banners', [
            'placement' => 'home_top', 'cta_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('cta_url');

        $this->actingAs($admin)->post('/admin/galleries', [
            'title_en' => 'Sports Day',
        ])->assertRedirect();
        $gallery = \App\Models\CmsGallery::firstOrFail();

        $this->actingAs($admin)->post("/admin/galleries/{$gallery->id}/items", [
            'media_id' => $media->id, 'caption_en' => 'Race',
        ])->assertRedirect();
        $this->assertSame(1, $gallery->items()->count());

        // Banner strip renders on homepage.
        $this->get('/')->assertOk()->assertSee('Admission Open');
        // Gallery public page shows the photo.
        $this->get('/gallery/'.$gallery->slug)->assertOk()->assertSee('Race');
    }

    private function userWithPermissions(array $keys): User
    {
        $role = Role::create([
            'institution_id' => null, 'key' => 'cc_'.uniqid(),
            'name' => 'Role', 'is_system' => false,
        ]);
        foreach ($keys as $key) {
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
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }
}
