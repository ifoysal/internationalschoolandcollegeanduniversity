<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homework_submissions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('homework_id')->constrained('homework')->cascadeOnDelete();
            $table->foreignUlid('enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->decimal('marks', 6, 2)->nullable();
            $table->string('status', 20)->default('submitted');
            $table->timestamps();

            $table->unique(['homework_id', 'enrollment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homework_submissions');
    }
};
