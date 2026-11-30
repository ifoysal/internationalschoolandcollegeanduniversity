<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30)->default('notice');
            $table->string('title');
            $table->string('title_bn')->nullable();
            $table->text('body');
            $table->string('body_bn')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->char('created_by', 26)->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
