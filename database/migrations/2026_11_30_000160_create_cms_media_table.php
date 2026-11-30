<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_media', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('file_upload_id')->nullable()->constrained('file_uploads')->nullOnDelete();
            $table->string('kind', 20)->default('image');
            $table->string('disk', 30)->default('local');
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('alt_en')->nullable();
            $table->string('alt_bn')->nullable();
            $table->text('caption_en')->nullable();
            $table->text('caption_bn')->nullable();
            $table->string('credit')->nullable();
            $table->string('visibility', 20)->default('public');
            $table->unsignedInteger('usage_count')->default(0);
            $table->char('created_by', 26)->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'kind', 'visibility']);
            $table->index(['disk', 'path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_media');
    }
};
