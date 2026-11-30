<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_campaigns', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->text('body');
            $table->string('audience', 30)->default('all'); // all/students/staff_guardians
            $table->string('purpose', 30)->default('promotional');
            $table->string('status', 20)->default('queued')->index(); // queued/sending/sent/failed
            $table->unsignedInteger('recipient_count')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('sms_logs', function (Blueprint $table) {
            $table->foreignUlid('sms_campaign_id')->nullable()->after('purpose')->constrained('sms_campaigns')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sms_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sms_campaign_id');
        });
        Schema::dropIfExists('sms_campaigns');
    }
};
