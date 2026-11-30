<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subject_combination_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('combination_id')->constrained('subject_combinations')->cascadeOnDelete();
            $table->foreignUlid('subject_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['combination_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_combination_items');
    }
};
