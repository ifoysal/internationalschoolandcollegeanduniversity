<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grading_scale_versions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('grading_scale_id')->constrained()->cascadeOnDelete();
            $table->string('version', 40);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->char('approved_by', 26)->nullable()->index();
            $table->timestamps();

            $table->unique(['grading_scale_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grading_scale_versions');
    }
};
