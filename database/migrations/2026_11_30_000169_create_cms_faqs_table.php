<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_faqs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('scope_type', 40)->default('global');
            $table->char('scope_id', 26)->nullable()->index();
            $table->string('question_en');
            $table->string('question_bn')->nullable();
            $table->text('answer_en');
            $table->text('answer_bn')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->string('status', 20)->default('published');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['scope_type', 'scope_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_faqs');
    }
};
