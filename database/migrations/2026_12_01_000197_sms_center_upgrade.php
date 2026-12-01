<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_templates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->text('body');
            $table->string('purpose', 30)->default('promotional');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('sms_campaigns', function (Blueprint $table) {
            $table->foreignUlid('template_id')->nullable()->after('created_by')
                ->constrained('sms_templates')->nullOnDelete();
            $table->string('sender_id', 20)->nullable()->after('purpose');
            $table->timestamp('scheduled_at')->nullable()->after('status')->index();
            $table->timestamp('started_at')->nullable()->after('scheduled_at');
            $table->timestamp('completed_at')->nullable()->after('started_at');
        });

        Schema::table('sms_logs', function (Blueprint $table) {
            $table->string('sender_id', 20)->nullable()->after('provider');
        });
    }

    public function down(): void
    {
        Schema::table('sms_campaigns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('template_id');
            $table->dropColumn(['sender_id', 'scheduled_at', 'started_at', 'completed_at']);
        });
        Schema::table('sms_logs', function (Blueprint $table) {
            $table->dropColumn('sender_id');
        });
        Schema::dropIfExists('sms_templates');
    }
};
