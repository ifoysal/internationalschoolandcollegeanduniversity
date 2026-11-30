<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_branches', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 30);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->unsignedBigInteger('fine_per_day_poisha')->default(0);
            $table->boolean('is_main')->default(false);
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'code']);
        });

        Schema::create('book_categories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('parent_id')->nullable()->constrained('book_categories')->nullOnDelete();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('book_authors', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->text('bio')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('book_publishers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('books', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('library_branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('category_id')->nullable()->constrained('book_categories')->nullOnDelete();
            $table->foreignUlid('publisher_id')->nullable()->constrained('book_publishers')->nullOnDelete();
            $table->foreignUlid('cover_image_id')->nullable()->constrained('cms_media')->nullOnDelete();
            $table->string('title_en');
            $table->string('title_bn')->nullable();
            $table->string('isbn', 20)->nullable()->index();
            $table->unsignedSmallInteger('publication_year')->nullable();
            $table->string('edition', 20)->nullable();
            $table->string('language', 10)->default('en');
            $table->unsignedSmallInteger('pages')->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_bn')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'status']);
        });

        Schema::create('book_author', function (Blueprint $table) {
            $table->foreignUlid('book_id')->constrained('books')->cascadeOnDelete();
            $table->foreignUlid('book_author_id')->constrained('book_authors')->cascadeOnDelete();

            $table->primary(['book_id', 'book_author_id']);
        });

        Schema::create('book_copies', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('book_id')->constrained('books')->cascadeOnDelete();
            $table->foreignUlid('library_branch_id')->constrained('library_branches')->cascadeOnDelete();
            $table->string('accession_no', 60);
            $table->string('barcode', 60)->nullable()->unique();
            $table->string('status', 20)->default('available')->index();
            $table->string('condition', 20)->default('good');
            $table->date('acquired_on')->nullable();
            $table->unsignedBigInteger('price_poisha')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['library_branch_id', 'accession_no']);
        });

        Schema::create('library_memberships', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('library_branch_id')->constrained('library_branches')->cascadeOnDelete();
            $table->string('member_type', 20)->default('student');
            $table->foreignUlid('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignUlid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('membership_no', 40);
            $table->string('status', 20)->default('active')->index();
            $table->date('issued_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'membership_no']);
            $table->index(['member_type', 'student_id']);
            $table->index(['member_type', 'user_id']);
        });

        Schema::create('book_issues', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('book_copy_id')->constrained('book_copies')->cascadeOnDelete();
            $table->foreignUlid('library_membership_id')->constrained('library_memberships')->cascadeOnDelete();
            $table->char('issued_by', 26)->nullable()->index();
            $table->timestamp('issued_at');
            $table->timestamp('due_at');
            $table->timestamp('returned_at')->nullable();
            $table->string('status', 20)->default('issued')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'due_at']);
        });

        Schema::create('book_returns', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('book_issue_id')->constrained('book_issues')->cascadeOnDelete();
            $table->foreignUlid('book_copy_id')->constrained('book_copies')->cascadeOnDelete();
            $table->foreignUlid('library_membership_id')->constrained('library_memberships')->cascadeOnDelete();
            $table->char('returned_by', 26)->nullable();
            $table->timestamp('returned_at');
            $table->string('condition_on_return', 20)->nullable();
            $table->unsignedBigInteger('fine_poisha')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('book_reservations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('book_id')->constrained('books')->cascadeOnDelete();
            $table->foreignUlid('library_membership_id')->constrained('library_memberships')->cascadeOnDelete();
            $table->foreignUlid('book_copy_id')->nullable()->constrained('book_copies')->nullOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('requested_at');
            $table->timestamp('expires_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('library_fines', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('library_membership_id')->constrained('library_memberships')->cascadeOnDelete();
            $table->foreignUlid('book_issue_id')->nullable()->constrained('book_issues')->nullOnDelete();
            $table->string('fine_type', 20)->default('overdue');
            $table->unsignedBigInteger('amount_poisha');
            $table->string('status', 20)->default('pending')->index();
            $table->string('reason')->nullable();
            $table->char('issued_by', 26)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_fines');
        Schema::dropIfExists('book_reservations');
        Schema::dropIfExists('book_returns');
        Schema::dropIfExists('book_issues');
        Schema::dropIfExists('library_memberships');
        Schema::dropIfExists('book_copies');
        Schema::dropIfExists('book_author');
        Schema::dropIfExists('books');
        Schema::dropIfExists('book_publishers');
        Schema::dropIfExists('book_authors');
        Schema::dropIfExists('book_categories');
        Schema::dropIfExists('library_branches');
    }
};
