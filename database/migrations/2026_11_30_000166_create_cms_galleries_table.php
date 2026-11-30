<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_galleries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('title_en');
            $table->string('title_bn')->nullable();
            $table->string('slug', 180)->unique();
            $table->text('description_en')->nullable();
            $table->text('description_bn')->nullable();
            $table->foreignUlid('cover_image_id')->nullable()->constrained('cms_media')->nullOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_galleries');
    }
};
