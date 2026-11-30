<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('program_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('education_level_id')->constrained();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->unsignedSmallInteger('sequence')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['program_id', 'name_en']);
            $table->index(['campus_id', 'education_level_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classes');
    }
};
