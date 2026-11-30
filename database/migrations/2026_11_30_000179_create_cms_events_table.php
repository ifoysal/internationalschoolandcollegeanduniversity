<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('cover_image_id')->nullable()->constrained('cms_media')->nullOnDelete();
            $table->string('slug')->nullable();
            $table->string('title_en');
            $table->string('title_bn')->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_bn')->nullable();
            $table->string('venue_en')->nullable();
            $table->string('venue_bn')->nullable();
            $table->string('event_type', 40)->default('general');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->char('created_by', 26)->nullable()->index();
            $table->char('approved_by', 26)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'slug']);
            $table->index(['status', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_events');
    }
};
