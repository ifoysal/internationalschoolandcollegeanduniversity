<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_homepage_sections', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('title_en')->nullable();
            $table->string('title_bn')->nullable();
            $table->text('subtitle_en')->nullable();
            $table->text('subtitle_bn')->nullable();
            $table->longText('body_en')->nullable();
            $table->longText('body_bn')->nullable();
            $table->string('data_source', 40)->default('manual');
            $table->json('data_config')->nullable();
            $table->foreignUlid('image_id')->nullable()->constrained('cms_media')->nullOnDelete();
            $table->string('cta_label_en')->nullable();
            $table->string('cta_label_bn')->nullable();
            $table->string('cta_url')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('education_level_id')->nullable()->constrained()->nullOnDelete();
            $table->string('audience', 20)->default('all');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'is_visible', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_homepage_sections');
    }
};
