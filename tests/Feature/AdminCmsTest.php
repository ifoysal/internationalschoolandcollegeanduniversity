<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\CmsHomepageSection;
use App\Models\CmsMenu;
use App\Models\CmsMenuItem;
use App\Models\CmsPage;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCmsTest extends TestCase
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

    private function userWithPermissions(array $permissionKeys): User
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
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    private function admin(): User
    {
        return $this->userWithPermissions(['website.pages.view', 'website.pages.create', 'website.pages.update', 'website.pages.publish', 'website.manage', 'website.menus.manage']);
    }

    public function test_cms_page_crud_and_publication(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/cms-pages', [
            'type' => 'page', 'title_en' => 'About the Institute',
            'body_en' => 'We are a fine institution.',
            'status' => 'published', 'published_at' => now()->subHour()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $page = CmsPage::firstOrFail();
        $this->assertSame('about-the-institute', $page->slug);
        $this->assertTrue($page->isLive());

        $this->get('/pages/'.$page->slug)
            ->assertOk()
            ->assertSee('About the Institute')
            ->assertSee('We are a fine institution.');

        // Draft is not public.
        $page->update(['status' => 'draft']);
        $this->get('/pages/'.$page->slug)->assertNotFound();
    }

    public function test_cms_page_requires_permission(): void
    {
        $user = $this->userWithPermissions([]);

        $this->actingAs($user)->get('/admin/cms-pages')->assertForbidden();
        $this->actingAs($user)->get('/admin/cms-pages/create')->assertForbidden();
    }

    public function test_homepage_sections_render_when_visible(): void
    {
        CmsHomepageSection::create([
            'institution_id' => $this->institution->id,
            'type' => 'cta', 'title_en' => 'Apply Today',
            'body_en' => 'Join us now.', 'cta_url' => '/contact',
            'cta_label_en' => 'Contact Us',
            'sort_order' => 1, 'is_visible' => true,
        ]);
        CmsHomepageSection::create([
            'institution_id' => $this->institution->id,
            'type' => 'cta', 'title_en' => 'Hidden Section',
            'sort_order' => 0, 'is_visible' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Apply Today')
            ->assertSee('Join us now.')
            ->assertDontSee('Hidden Section');
    }

    public function test_homepage_sections_hidden_outside_window(): void
    {
        CmsHomepageSection::create([
            'institution_id' => $this->institution->id,
            'type' => 'cta', 'title_en' => 'Expired Promo',
            'sort_order' => 1, 'is_visible' => true,
            'starts_at' => now()->subDays(10), 'ends_at' => now()->subDay(),
        ]);

        $this->get('/')->assertOk()->assertDontSee('Expired Promo');
    }

    public function test_cms_menu_drives_public_nav(): void
    {
        $menu = CmsMenu::create([
            'institution_id' => $this->institution->id,
            'location' => 'header', 'name' => 'Header', 'is_active' => true,
        ]);
        $page = CmsPage::create([
            'institution_id' => $this->institution->id,
            'type' => 'page', 'title_en' => 'Vision',
            'body_en' => 'Our vision.', 'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
        CmsMenuItem::create([
            'menu_id' => $menu->id, 'label_en' => 'Vision 2030',
            'label_bn' => 'ভিশন ২০৩০', 'link_type' => 'page',
            'cms_page_id' => $page->id, 'is_visible' => true, 'sort_order' => 0,
        ]);
        CmsMenuItem::create([
            'menu_id' => $menu->id, 'label_en' => 'Programs',
            'link_type' => 'route', 'route_name' => 'public.programs.index',
            'is_visible' => true, 'sort_order' => 1,
        ]);

        $this->get('/')->assertOk()->assertSee('Vision 2030')->assertSee('Programs');
        $this->get('/locale/bn')->assertRedirect();
        $this->get('/')->assertOk()->assertSee('ভিশন ২০৩০');
    }

    public function test_footer_and_mobile_menus_render_in_layout(): void
    {
        $footer = CmsMenu::create([
            'institution_id' => $this->institution->id,
            'location' => 'footer', 'name' => 'Footer', 'is_active' => true,
        ]);
        CmsMenuItem::create([
            'menu_id' => $footer->id, 'label_en' => 'Alumni Portal',
            'link_type' => 'url', 'url' => 'https://example.com/alumni',
            'is_visible' => true, 'sort_order' => 0,
        ]);
        $mobile = CmsMenu::create([
            'institution_id' => $this->institution->id,
            'location' => 'mobile', 'name' => 'Mobile', 'is_active' => true,
        ]);
        CmsMenuItem::create([
            'menu_id' => $mobile->id, 'label_en' => 'Mobile Only Link',
            'link_type' => 'route', 'route_name' => 'public.faqs',
            'is_visible' => true, 'sort_order' => 0,
        ]);

        $this->get('/')->assertOk()
            ->assertSee('Alumni Portal')
            ->assertSee('Mobile Only Link');
    }

    public function test_menu_item_validation(): void
    {
        $admin = $this->admin();
        $menu = CmsMenu::create([
            'institution_id' => $this->institution->id,
            'location' => 'header', 'name' => 'Header', 'is_active' => true,
        ]);

        $this->actingAs($admin)->post("/admin/menus/{$menu->id}/items", [
            'label_en' => 'Bad', 'link_type' => 'route',
        ])->assertSessionHasErrors('route_name');

        $this->actingAs($admin)->post("/admin/menus/{$menu->id}/items", [
            'label_en' => 'Good', 'link_type' => 'route',
            'route_name' => 'public.home', 'is_visible' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('cms_menu_items', ['label_en' => 'Good']);
    }

    public function test_expired_page_not_public(): void
    {
        $page = CmsPage::create([
            'institution_id' => $this->institution->id,
            'type' => 'page', 'title_en' => 'Old News',
            'body_en' => 'Body', 'status' => 'published',
            'published_at' => now()->subDays(10), 'expires_at' => now()->subDay(),
        ]);

        $this->get('/pages/'.$page->slug)->assertNotFound();
    }

    public function test_media_upload_and_public_serving(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = $this->userWithPermissions(['website.media.manage']);

        $this->actingAs($admin)->post('/admin/media', [
            'file' => \Illuminate\Http\UploadedFile::fake()->image('logo.png', 400, 300),
            'alt_en' => 'Institute logo',
        ])->assertRedirect(route('admin.media.index'));

        $media = \App\Models\CmsMedia::firstOrFail();
        $this->assertSame('image', $media->kind);
        $this->assertSame(400, $media->width);
        $this->assertTrue(\Illuminate\Support\Facades\Storage::disk('public')->exists($media->path));

        // Public route streams the file.
        $this->get('/media/'.$media->id)->assertOk();
    }

    public function test_media_rejects_disallowed_file(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = $this->userWithPermissions(['website.media.manage']);

        $this->actingAs($admin)->post('/admin/media', [
            'file' => \Illuminate\Http\UploadedFile::fake()->create('evil.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('cms_media', 0);
    }

    public function test_private_media_not_publicly_served(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::disk('public')->put('media/secret.txt', 'secret');

        $media = \App\Models\CmsMedia::create([
            'institution_id' => $this->institution->id,
            'kind' => 'document', 'disk' => 'public', 'path' => 'media/secret.txt',
            'original_name' => 'secret.txt', 'mime_type' => 'text/plain',
            'size_bytes' => 6, 'visibility' => 'private',
        ]);

        $this->get('/media/'.$media->id)->assertNotFound();
    }

    public function test_page_update_creates_revision_snapshot(): void
    {
        $admin = $this->admin();

        $page = CmsPage::create([
            'institution_id' => $this->institution->id,
            'type' => 'page', 'title_en' => 'Original Title',
            'body_en' => 'Original body.', 'status' => 'draft',
        ]);

        $this->actingAs($admin)->put('/admin/cms-pages/'.$page->id, [
            'type' => 'page', 'title_en' => 'New Title',
            'body_en' => 'Updated body.', 'status' => 'draft',
        ])->assertRedirect();

        $revision = $page->revisions()->firstOrFail();
        $this->assertSame(1, $revision->version_no);
        $this->assertSame('Original Title', $revision->snapshot['title_en']);
        $this->assertSame('Original body.', $revision->snapshot['body_en']);
    }

    public function test_review_workflow_and_revision_restore(): void
    {
        $editor = $this->userWithPermissions(['website.pages.view', 'website.pages.update']);
        $approver = $this->userWithPermissions(['website.approvals.manage']);

        $page = CmsPage::create([
            'institution_id' => $this->institution->id,
            'type' => 'page', 'title_en' => 'Policy', 'body_en' => 'v1',
            'status' => 'draft',
        ]);

        // Editor submits for review.
        $this->actingAs($editor)->post("/admin/cms-pages/{$page->id}/submit-review")->assertRedirect();
        $this->assertSame('pending_review', $page->fresh()->status);

        // Approver approves.
        $this->actingAs($approver)->post("/admin/cms-pages/{$page->id}/review", [
            'decision' => 'approved', 'note' => 'Looks good',
        ])->assertRedirect();
        $this->assertSame('approved', $page->fresh()->status);
        $this->assertNotNull($page->fresh()->approved_by);
        $this->assertDatabaseHas('cms_publication_approvals', [
            'approvable_id' => $page->id, 'decision' => 'approved',
        ]);

        // Editor without approvals permission cannot review.
        $this->actingAs($editor)->post("/admin/cms-pages/{$page->id}/review", [
            'decision' => 'approved',
        ])->assertForbidden();

        // Revision restore: change title via the controller (which snapshots), then restore.
        $this->actingAs($editor)->put("/admin/cms-pages/{$page->id}", [
            'type' => 'page', 'title_en' => 'Changed', 'body_en' => 'v1', 'status' => 'approved',
        ])->assertRedirect();
        $rev = $page->revisions()->latest('version_no')->first();
        $this->assertNotNull($rev);
        $this->actingAs($editor)->post("/admin/cms-pages/{$page->id}/revisions/{$rev->id}/restore")->assertRedirect();
        $this->assertSame('Policy', $page->fresh()->title_en);
    }
}
