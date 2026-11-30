<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_content_revisions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('revisionable_type', 120);
            $table->char('revisionable_id', 26);
            $table->unsignedInteger('version_no');
            $table->json('snapshot');
            $table->char('editor_id', 26)->nullable()->index();
            $table->string('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['revisionable_type', 'revisionable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_content_revisions');
    }
};
