<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_leadership_messages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('person_name');
            $table->string('designation_en');
            $table->string('designation_bn')->nullable();
            $table->foreignUlid('photo_id')->nullable()->constrained('cms_media')->nullOnDelete();
            $table->text('intro_en')->nullable();
            $table->text('intro_bn')->nullable();
            $table->longText('message_en')->nullable();
            $table->longText('message_bn')->nullable();
            $table->char('person_user_id', 26)->nullable()->index();
            $table->string('page_slug', 180)->nullable();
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
        Schema::dropIfExists('cms_leadership_messages');
    }
};
