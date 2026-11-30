<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Internal notices (targeted; distinct from public CMS announcements).
        Schema::create('notices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('title_bn')->nullable();
            $table->text('body');
            $table->text('body_bn')->nullable();
            $table->string('audience', 20)->default('all'); // all/students/guardians/staff
            $table->string('status', 20)->default('draft')->index(); // draft/published/archived
            $table->timestamp('published_at')->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('notice_recipients', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('notice_id')->constrained('notices')->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['notice_id', 'user_id']);
        });

        // Internal messaging.
        Schema::create('message_threads', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('subject');
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('message_participants', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('message_thread_id')->constrained('message_threads')->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();

            $table->unique(['message_thread_id', 'user_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('message_thread_id')->constrained('message_threads')->cascadeOnDelete();
            $table->foreignUlid('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        // Notifications.
        Schema::create('notification_templates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('key', 60);
            $table->string('channel', 20)->default('in_app'); // in_app/email/sms
            $table->string('locale', 5)->default('en');
            $table->string('subject')->nullable();
            $table->text('body');
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();

            $table->unique(['institution_id', 'key', 'channel', 'locale']);
        });

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel', 20); // in_app/email/sms
            $table->string('template_key', 60)->nullable();
            $table->string('recipient', 160)->nullable(); // email/phone for external channels
            $table->string('subject')->nullable();
            $table->text('body')->nullable();
            $table->string('status', 20)->default('queued')->index(); // queued/sent/failed/read
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('communication_preferences', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('channel', 20);
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'channel']);
        });

        // Issued documents (certificates, transcripts, letters, ID cards).
        Schema::create('document_templates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('key', 60);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->string('document_type', 40)->default('certificate'); // certificate/transcript/letter/id_card/other
            $table->text('body')->nullable(); // body template with {{placeholders}}
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();

            $table->unique(['institution_id', 'key']);
        });

        Schema::create('issued_documents', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('document_no', 40);
            $table->foreignUlid('document_template_id')->nullable()->constrained('document_templates')->nullOnDelete();
            $table->string('document_type', 40)->default('certificate');
            $table->string('subject_type', 40); // student/employee/guardian/other
            $table->string('subject_id', 26);
            $table->foreignUlid('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignUlid('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('verification_token', 64)->unique();
            $table->string('status', 20)->default('issued')->index(); // issued/revoked/expired
            $table->json('payload')->nullable(); // rendered snapshot data
            $table->timestamps();

            $table->unique(['institution_id', 'document_no']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issued_documents');
        Schema::dropIfExists('document_templates');
        Schema::dropIfExists('communication_preferences');
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('notification_templates');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('message_participants');
        Schema::dropIfExists('message_threads');
        Schema::dropIfExists('notice_recipients');
        Schema::dropIfExists('notices');
    }
};
