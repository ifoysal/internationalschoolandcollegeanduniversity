<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_documents', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('title_en');
            $table->string('title_bn')->nullable();
            $table->string('slug', 180)->unique();
            $table->text('description_en')->nullable();
            $table->text('description_bn')->nullable();
            $table->string('category', 60)->default('general');
            $table->foreignUlid('media_id')->nullable()->constrained('cms_media')->nullOnDelete();
            $table->string('file_path');
            $table->string('file_name')->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('audience', 20)->default('all');
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('education_level_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('download_count')->default(0);
            $table->char('created_by', 26)->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'category', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_documents');
    }
};
