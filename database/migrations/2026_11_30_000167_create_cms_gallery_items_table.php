<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_gallery_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('gallery_id')->constrained('cms_galleries')->cascadeOnDelete();
            $table->foreignUlid('media_id')->constrained('cms_media')->cascadeOnDelete();
            $table->string('caption_en')->nullable();
            $table->string('caption_bn')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['gallery_id', 'media_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_gallery_items');
    }
};
