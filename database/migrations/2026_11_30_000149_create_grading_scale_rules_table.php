<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grading_scale_rules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('version_id')->constrained('grading_scale_versions')->cascadeOnDelete();
            $table->decimal('min_percent', 5, 2);
            $table->decimal('max_percent', 5, 2);
            $table->string('letter', 5);
            $table->decimal('grade_point', 4, 2)->nullable();
            $table->string('remark')->nullable();
            $table->timestamps();

            $table->index(['version_id', 'min_percent', 'max_percent']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grading_scale_rules');
    }
};
