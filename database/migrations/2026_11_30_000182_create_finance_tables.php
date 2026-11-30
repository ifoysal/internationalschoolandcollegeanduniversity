<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- Fee master data ----
        Schema::create('fee_categories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->timestamps();
        });

        Schema::create('fee_types', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('category_id')->nullable()->constrained('fee_categories')->nullOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->boolean('is_recurring')->default(false);
            $table->boolean('is_system')->default(false);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('fee_structures', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('program_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('name');
            $table->string('status', 20)->default('draft');
            $table->timestamps();

            $table->index(['campus_id', 'academic_year_id']);
        });

        Schema::create('fee_structure_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('structure_id')->constrained('fee_structures')->cascadeOnDelete();
            $table->foreignUlid('fee_type_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('amount_poisha');
            $table->string('frequency', 20)->default('one_time'); // one_time, monthly, term
            $table->unsignedSmallInteger('due_day')->nullable();
            $table->timestamps();
        });

        Schema::create('student_fee_assignments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->foreignUlid('structure_id')->constrained('fee_structures')->cascadeOnDelete();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->timestamps();

            $table->index(['enrollment_id', 'effective_from']);
        });

        Schema::create('student_fee_adjustments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->foreignUlid('fee_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20); // discount, waiver, surcharge
            $table->bigInteger('amount_poisha');
            $table->string('reason')->nullable();
            $table->foreignUlid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        // ---- Payment rails ----
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('key', 40)->unique();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->string('key', 40)->unique();
            $table->text('config')->nullable(); // encrypted JSON
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_no', 60);
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete();
            $table->string('billing_name_snapshot')->nullable();
            $table->string('status', 20)->default('draft'); // draft, issued, partial, paid, cancelled, void
            $table->date('issue_date')->nullable();
            $table->date('due_date')->nullable();
            $table->bigInteger('total_poisha')->default(0);
            $table->bigInteger('paid_poisha')->default(0);
            $table->bigInteger('discount_poisha')->default(0);
            $table->bigInteger('balance_poisha')->default(0);
            $table->foreignUlid('journal_entry_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'invoice_no']);
            $table->index(['student_id', 'status']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('fee_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->decimal('qty', 8, 2)->default(1);
            $table->bigInteger('unit_poisha')->default(0);
            $table->bigInteger('discount_poisha')->default(0);
            $table->bigInteger('total_poisha')->default(0);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('receipt_no', 60);
            $table->string('payer_name')->nullable();
            $table->foreignUlid('method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->foreignUlid('gateway_id')->nullable()->constrained('payment_gateways')->nullOnDelete();
            $table->string('provider')->nullable();
            $table->string('provider_txn_id')->nullable();
            $table->string('idempotency_key', 80)->nullable();
            $table->bigInteger('amount_poisha');
            $table->string('status', 20)->default('initiated'); // initiated, pending, verified, failed, reversed
            $table->timestamp('received_at')->nullable();
            $table->foreignUlid('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['provider', 'provider_txn_id']);
            $table->unique(['idempotency_key']);
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('invoice_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('amount_poisha');
            $table->timestamps();

            $table->unique(['payment_id', 'invoice_id']);
        });

        Schema::create('payment_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('payment_id')->constrained()->cascadeOnDelete();
            $table->string('provider')->nullable();
            $table->string('event_id', 120)->nullable();
            $table->string('event_type', 60)->nullable();
            $table->string('raw_payload_hash', 64)->nullable();
            $table->boolean('signature_ok')->default(false);
            $table->timestamp('received_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'event_id']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('payment_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('amount_poisha');
            $table->string('status', 20)->default('requested'); // requested, approved, processed, rejected
            $table->string('reason')->nullable();
            $table->foreignUlid('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // ---- Scholarships & discounts ----
        Schema::create('scholarships', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->string('criteria', 40)->default('merit'); // merit, need, sports, staff_child, other
            $table->unsignedSmallInteger('percent_bp')->nullable(); // basis points, e.g. 2500 = 25%
            $table->bigInteger('amount_poisha')->nullable();
            $table->foreignUlid('fee_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('scholarship_applications', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('scholarship_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('submitted'); // submitted, approved, rejected
            $table->text('criteria_data')->nullable();
            $table->foreignUlid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['scholarship_id', 'student_id']);
        });

        Schema::create('student_scholarships', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->foreignUlid('scholarship_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('amount_poisha')->nullable();
            $table->unsignedSmallInteger('percent_bp')->nullable();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->timestamps();
        });

        Schema::create('discount_rules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name_en');
            $table->string('criteria', 60)->nullable(); // e.g. sibling_count, early_payment
            $table->unsignedSmallInteger('percent_bp')->nullable();
            $table->bigInteger('amount_poisha')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // ---- Accounting core ----
        Schema::create('financial_years', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('name', 20);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamp('locked_at')->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamps();

            $table->unique(['institution_id', 'name']);
        });

        Schema::create('accounting_periods', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('financial_year_id')->constrained()->cascadeOnDelete();
            $table->string('name', 30);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->string('type', 20); // asset, liability, equity, income, expense
            $table->foreignUlid('parent_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->boolean('is_postable')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['institution_id', 'code']);
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('entry_no', 60);
            $table->foreignUlid('financial_year_id')->nullable()->constrained()->nullOnDelete();
            $table->date('posted_on');
            $table->string('source_type', 60)->nullable();
            $table->string('source_id', 40)->nullable();
            $table->string('memo')->nullable();
            $table->string('status', 20)->default('draft'); // draft, posted, reversed
            $table->foreignUlid('reversal_of_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->bigInteger('total_debit_poisha')->default(0);
            $table->bigInteger('total_credit_poisha')->default(0);
            $table->foreignUlid('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();

            $table->unique(['institution_id', 'entry_no']);
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->foreignUlid('account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->bigInteger('debit_poisha')->default(0);
            $table->bigInteger('credit_poisha')->default(0);
            $table->string('memo')->nullable();
            $table->timestamps();

            $table->index('entry_id');
        });

        Schema::create('cash_accounts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->string('name');
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->string('bank_name');
            $table->string('account_no', 60)->nullable();
            $table->string('branch')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('bank_account_id')->constrained()->cascadeOnDelete();
            $table->date('txn_date');
            $table->string('description')->nullable();
            $table->bigInteger('debit_poisha')->default(0);
            $table->bigInteger('credit_poisha')->default(0);
            $table->bigInteger('balance_poisha')->nullable();
            $table->foreignUlid('journal_entry_id')->nullable();
            $table->timestamps();

            $table->index(['bank_account_id', 'txn_date']);
        });

        Schema::create('bank_reconciliations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('bank_account_id')->constrained()->cascadeOnDelete();
            $table->date('reconciled_on');
            $table->bigInteger('statement_balance_poisha')->nullable();
            $table->bigInteger('book_balance_poisha')->nullable();
            $table->string('status', 20)->default('draft'); // draft, reconciled, disputed
            $table->foreignUlid('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
            $table->string('expense_no', 60);
            $table->date('expense_date');
            $table->string('payee')->nullable();
            $table->string('description')->nullable();
            $table->bigInteger('amount_poisha');
            $table->string('payment_method', 30)->nullable();
            $table->string('status', 20)->default('pending'); // pending, approved, paid, rejected
            $table->foreignUlid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('journal_entry_id')->nullable();
            $table->timestamps();

            $table->unique(['campus_id', 'expense_no']);
        });

        Schema::create('income_records', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->string('income_no', 60);
            $table->date('income_date');
            $table->string('source')->nullable();
            $table->string('description')->nullable();
            $table->bigInteger('amount_poisha');
            $table->foreignUlid('journal_entry_id')->nullable();
            $table->timestamps();

            $table->unique(['campus_id', 'income_no']);
        });

        Schema::create('financial_approvals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('subject_type', 60);
            $table->string('subject_id', 40);
            $table->foreignUlid('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 20); // approved, rejected
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_approvals');
        Schema::dropIfExists('income_records');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('bank_reconciliations');
        Schema::dropIfExists('bank_transactions');
        Schema::dropIfExists('bank_accounts');
        Schema::dropIfExists('cash_accounts');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('chart_of_accounts');
        Schema::dropIfExists('accounting_periods');
        Schema::dropIfExists('financial_years');
        Schema::dropIfExists('discount_rules');
        Schema::dropIfExists('student_scholarships');
        Schema::dropIfExists('scholarship_applications');
        Schema::dropIfExists('scholarships');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('payment_gateways');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('student_fee_adjustments');
        Schema::dropIfExists('student_fee_assignments');
        Schema::dropIfExists('fee_structure_items');
        Schema::dropIfExists('fee_structures');
        Schema::dropIfExists('fee_types');
        Schema::dropIfExists('fee_categories');
    }
};
