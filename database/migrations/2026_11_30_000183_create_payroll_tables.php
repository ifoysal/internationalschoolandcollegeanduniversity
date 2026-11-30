<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_grades', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 30);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->bigInteger('min_poisha')->nullable();
            $table->bigInteger('max_poisha')->nullable();
            $table->timestamps();
        });

        Schema::create('salary_structures', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 40);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['campus_id', 'code']);
        });

        Schema::create('salary_components', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('structure_id')->constrained('salary_structures')->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->string('type', 20); // earning, deduction
            $table->string('calc_method', 20)->default('fixed'); // fixed, percent_of_basic
            $table->bigInteger('amount_poisha')->nullable();
            $table->unsignedSmallInteger('percent_bp')->nullable();
            $table->boolean('is_taxable')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['structure_id', 'code']);
        });

        Schema::create('employee_contracts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('employee_id')->constrained()->cascadeOnDelete();
            $table->string('contract_type', 40)->default('permanent'); // permanent, contract, part_time, probation
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->foreignUlid('salary_structure_id')->nullable()->constrained('salary_structures')->nullOnDelete();
            $table->string('status', 20)->default('active'); // active, expired, terminated
            $table->timestamps();
        });

        Schema::create('employee_salary_assignments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('structure_id')->constrained('salary_structures')->cascadeOnDelete();
            $table->bigInteger('base_poisha')->default(0);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'effective_from']);
        });

        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->string('kind', 20)->default('monthly'); // monthly, weekly, daily
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('open'); // open, closed
            $table->timestamps();
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('draft'); // draft, approved, paid, posted
            $table->foreignUlid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['period_id', 'campus_id']);
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $table->foreignUlid('employee_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('gross_poisha')->default(0);
            $table->bigInteger('deduction_poisha')->default(0);
            $table->bigInteger('net_poisha')->default(0);
            $table->string('status', 20)->default('calculated'); // calculated, approved, paid
            $table->timestamps();

            $table->unique(['run_id', 'employee_id']);
        });

        Schema::create('payroll_item_components', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('payroll_item_id')->constrained('payroll_items')->cascadeOnDelete();
            $table->foreignUlid('component_id')->constrained('salary_components')->cascadeOnDelete();
            $table->string('component_type', 20); // earning, deduction
            $table->bigInteger('amount_poisha')->default(0);
            $table->timestamps();
        });

        Schema::create('salary_payments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('payroll_item_id')->constrained('payroll_items')->cascadeOnDelete();
            $table->foreignUlid('method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->date('paid_on');
            $table->string('reference', 80)->nullable();
            $table->foreignUlid('journal_entry_id')->nullable();
            $table->timestamps();
        });

        Schema::create('employee_leave_balances', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('leave_type_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('entitled_days', 5, 1)->default(0);
            $table->decimal('used_days', 5, 1)->default(0);
            $table->decimal('carried_over', 5, 1)->default(0);
            $table->timestamps();

            $table->unique(['employee_id', 'leave_type_id', 'academic_year_id'], 'elb_employee_type_year');
        });

        Schema::create('employee_documents', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('employee_id')->constrained()->cascadeOnDelete();
            $table->string('doc_type', 60);
            $table->string('title')->nullable();
            $table->foreignUlid('file_id')->nullable()->constrained('file_uploads')->nullOnDelete();
            $table->date('expires_on')->nullable();
            $table->timestamps();
        });

        Schema::create('employee_clearances', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('employee_id')->constrained()->cascadeOnDelete();
            $table->string('item', 80);
            $table->string('status', 20)->default('pending'); // pending, cleared, blocked
            $table->text('note')->nullable();
            $table->foreignUlid('cleared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_clearances');
        Schema::dropIfExists('employee_documents');
        Schema::dropIfExists('employee_leave_balances');
        Schema::dropIfExists('salary_payments');
        Schema::dropIfExists('payroll_item_components');
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('payroll_periods');
        Schema::dropIfExists('employee_salary_assignments');
        Schema::dropIfExists('employee_contracts');
        Schema::dropIfExists('salary_components');
        Schema::dropIfExists('salary_structures');
        Schema::dropIfExists('salary_grades');
    }
};
