<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_versions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('curriculum_id')->constrained()->cascadeOnDelete();
            $table->string('version', 40);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();

            $table->unique(['curriculum_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum_versions');
    }
};
