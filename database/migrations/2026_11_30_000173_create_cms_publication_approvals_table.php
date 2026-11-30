<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_publication_approvals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('approvable_type', 120);
            $table->char('approvable_id', 26);
            $table->char('requested_by', 26)->nullable()->index();
            $table->char('approved_by', 26)->nullable()->index();
            $table->string('decision', 20)->default('pending');
            $table->text('note')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['approvable_type', 'approvable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_publication_approvals');
    }
};
