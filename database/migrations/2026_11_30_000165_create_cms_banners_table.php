<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_banners', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('placement', 30)->default('hero');
            $table->string('title_en');
            $table->string('title_bn')->nullable();
            $table->string('subtitle_en')->nullable();
            $table->string('subtitle_bn')->nullable();
            $table->text('body_en')->nullable();
            $table->text('body_bn')->nullable();
            $table->foreignUlid('image_desktop_id')->nullable()->constrained('cms_media')->nullOnDelete();
            $table->foreignUlid('image_mobile_id')->nullable()->constrained('cms_media')->nullOnDelete();
            $table->string('cta_label_en')->nullable();
            $table->string('cta_label_bn')->nullable();
            $table->string('cta_url')->nullable();
            $table->string('alt_en')->nullable();
            $table->string('alt_bn')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('education_level_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'placement', 'is_visible']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_banners');
    }
};
