<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_testimonials', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('person_name');
            $table->string('role')->nullable();
            $table->text('quote_en');
            $table->text('quote_bn')->nullable();
            $table->foreignUlid('photo_id')->nullable()->constrained('cms_media')->nullOnDelete();
            $table->boolean('is_verified')->default(false);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->char('created_by', 26)->nullable()->index();
            $table->char('approved_by', 26)->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_testimonials');
    }
};
