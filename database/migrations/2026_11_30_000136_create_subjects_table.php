<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 40)->unique();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->foreignUlid('subject_category_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_credit_based')->default(false);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'is_credit_based']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
