<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_pages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40)->default('page')->index();
            $table->foreignUlid('parent_id')->nullable()->constrained('cms_pages')->nullOnDelete();
            $table->string('slug', 180)->unique();
            $table->string('title_en');
            $table->string('title_bn')->nullable();
            $table->text('excerpt_en')->nullable();
            $table->text('excerpt_bn')->nullable();
            $table->longText('body_en')->nullable();
            $table->longText('body_bn')->nullable();
            $table->string('template', 60)->default('default');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('seo_title_en')->nullable();
            $table->string('seo_title_bn')->nullable();
            $table->string('seo_description_en')->nullable();
            $table->string('seo_description_bn')->nullable();
            $table->foreignUlid('cover_image_id')->nullable()->constrained('cms_media')->nullOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('education_level_id')->nullable()->constrained()->nullOnDelete();
            $table->char('created_by', 26)->nullable()->index();
            $table->char('approved_by', 26)->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'type', 'status']);
            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_pages');
    }
};
