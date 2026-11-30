<?php

namespace Tests\Feature;

use App\Models\Institution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_on_public_pages(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_svg_upload_rejected(): void
    {
        Storage::fake('public');
        $institution = Institution::create(['name_en' => 'I', 'status' => 'active']);
        $user = \App\Models\User::factory()->create([
            'institution_id' => $institution->id,
            'password' => Hash::make('x'), 'must_change_password' => false,
        ]);
        $role = \App\Models\Role::create([
            'institution_id' => null, 'key' => 't_'.uniqid(), 'name' => 'T', 'is_system' => false,
        ]);
        $perm = \App\Models\Permission::firstOrCreate(
            ['key' => 'website.media.manage'],
            ['module' => 'website', 'description' => 'media'],
        );
        $role->permissions()->attach($perm->id);
        \App\Models\UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        $svg = UploadedFile::fake()->createWithContent(
            'icon.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
        );

        $this->actingAs($user)->post('/admin/media', ['file' => $svg])
            ->assertSessionHasErrors('file');
    }
}
