<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\ChartOfAccount;
use App\Models\EducationLevel;
use App\Models\FeeStructure;
use App\Models\FeeType;
use App\Models\Institution;
use App\Models\InstitutionSetting;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\Program;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentFeeAssignment;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\UserRole;
use Database\Seeders\FinanceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminFinanceTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campusA;

    private Campus $campusB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name_en' => 'Test Inst', 'status' => 'active']);
        $this->campusA = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'A',
            'name_en' => 'Campus A', 'type' => 'mixed', 'status' => 'active',
        ]);
        $this->campusB = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'B',
            'name_en' => 'Campus B', 'type' => 'mixed', 'status' => 'active',
        ]);
        $this->seed(FinanceSeeder::class);
    }

    private function userWithPermissions(array $permissionKeys, ?string $scopedCampusId = null): User
    {
        $role = Role::create([
            'institution_id' => null, 'key' => 'test_'.uniqid(),
            'name' => 'Test Role', 'is_system' => false,
        ]);
        foreach ($permissionKeys as $key) {
            $permission = Permission::firstOrCreate(
                ['key' => $key],
                ['module' => explode('.', $key)[0], 'description' => $key],
            );
            $role->permissions()->attach($permission->id);
        }
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'),
            'must_change_password' => false,
        ]);
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'campus_id' => $scopedCampusId,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    private function makeEnrollment(string $campusId = null, string $no = 'S-1'): StudentEnrollment
    {
        $campus = $campusId ? Campus::findOrFail($campusId) : $this->campusA;
        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => 'FY'.$no,
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        $level = EducationLevel::create(['code' => 'L'.$no, 'name_en' => 'Level '.$no, 'category' => 'secondary']);
        $program = Program::create([
            'campus_id' => $campus->id, 'education_level_id' => $level->id,
            'code' => 'P'.$no, 'name_en' => 'Program '.$no, 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $campus->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class '.$no, 'sequence' => 1,
        ]);
        $student = Student::create([
            'institution_id' => $this->institution->id, 'student_no' => $no, 'status' => 'active',
        ]);
        StudentProfile::create(['student_id' => $student->id, 'name_en' => 'Student '.$no]);

        return StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $campus->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'status' => 'active', 'started_on' => '2026-01-05',
        ]);
    }

    private function makeActiveStructure(string $campusId = null): array
    {
        $campus = $campusId ? Campus::findOrFail($campusId) : $this->campusA;
        $year = AcademicYear::firstOrCreate([
            'institution_id' => $this->institution->id, 'name' => '2026',
        ], ['starts_on' => '2026-01-01', 'ends_on' => '2026-12-31']);
        $type = FeeType::create(['code' => 'TUI-'.$campus->code, 'name_en' => 'Tuition', 'status' => 'active']);
        $structure = FeeStructure::create([
            'campus_id' => $campus->id, 'academic_year_id' => $year->id,
            'name' => 'Structure '.$campus->code, 'status' => 'active',
        ]);
        $structure->items()->create([
            'fee_type_id' => $type->id, 'amount_poisha' => 120000, 'frequency' => 'one_time',
        ]);

        return [$structure, $type, $year];
    }

    public function test_fee_type_and_structure_crud(): void
    {
        $admin = $this->userWithPermissions(['fees.view', 'fees.manage'], $this->campusA->id);

        $this->actingAs($admin)->post('/admin/fee-types/categories', [
            'name_en' => 'Academic', 'name_bn' => 'একাডেমিক',
        ])->assertRedirect(route('admin.fee-types.index'));

        $category = \App\Models\FeeCategory::firstOrFail();
        $this->actingAs($admin)->post('/admin/fee-types', [
            'category_id' => $category->id, 'code' => 'EXAM', 'name_en' => 'Exam Fee', 'is_recurring' => '1',
        ])->assertRedirect(route('admin.fee-types.index'));
        $this->assertDatabaseHas('fee_types', ['code' => 'EXAM', 'category_id' => $category->id]);

        [$structure] = $this->makeActiveStructure($this->campusA->id);
        $this->actingAs($admin)->post('/admin/fee-structures', [
            'campus_id' => $this->campusA->id, 'academic_year_id' => $structure->academic_year_id,
            'name' => 'New Structure', 'status' => 'draft',
            'items' => [[
                'fee_type_id' => FeeType::where('code', 'TUI-A')->firstOrFail()->id,
                'amount' => '500.00', 'frequency' => 'monthly', 'due_day' => 10,
            ]],
        ])->assertRedirect(route('admin.fee-structures.index'));

        $new = FeeStructure::where('name', 'New Structure')->firstOrFail();
        $this->assertSame(50000, (int) $new->items()->first()->amount_poisha);
    }

    public function test_assignment_rejects_cross_campus_structure(): void
    {
        $admin = $this->userWithPermissions(['fees.view', 'fees.manage'], $this->campusA->id);
        $enrollment = $this->makeEnrollment($this->campusA->id, 'S-A1');
        [$structureB] = $this->makeActiveStructure($this->campusB->id);

        $this->actingAs($admin)->post('/admin/fee-assignments', [
            'enrollment_id' => $enrollment->id, 'structure_id' => $structureB->id,
            'effective_from' => '2026-01-01',
        ])->assertStatus(422);

        [$structureA] = $this->makeActiveStructure($this->campusA->id);
        $this->actingAs($admin)->post('/admin/fee-assignments', [
            'enrollment_id' => $enrollment->id, 'structure_id' => $structureA->id,
            'effective_from' => '2026-01-01',
        ])->assertRedirect(route('admin.fee-assignments.index'));

        $this->assertDatabaseHas('student_fee_assignments', [
            'enrollment_id' => $enrollment->id, 'structure_id' => $structureA->id,
        ]);
    }

    public function test_invoice_issue_posts_journal_and_payment_settles(): void
    {
        $admin = $this->userWithPermissions(
            ['fees.view', 'fees.manage', 'invoices.view', 'invoices.manage', 'payments.view', 'payments.manage'],
            $this->campusA->id
        );
        $enrollment = $this->makeEnrollment($this->campusA->id, 'S-INV');
        [$structure] = $this->makeActiveStructure($this->campusA->id);

        $assignment = StudentFeeAssignment::create([
            'enrollment_id' => $enrollment->id, 'structure_id' => $structure->id,
            'effective_from' => '2026-01-01',
        ]);

        // Create draft invoice from the assignment.
        $this->actingAs($admin)->post('/admin/invoices', [
            'enrollment_id' => $enrollment->id, 'fee_assignment_id' => $assignment->id,
        ])->assertRedirect();

        $invoice = Invoice::firstOrFail();
        $this->assertSame('draft', $invoice->status);
        $this->assertSame(120000, (int) $invoice->total_poisha);
        $this->assertSame(120000, (int) $invoice->balance_poisha);

        // Issue → journal entry posted (Dr AR 1200, Cr income 4000).
        $this->actingAs($admin)->post("/admin/invoices/{$invoice->id}/issue")->assertRedirect();
        $invoice->refresh();
        $this->assertSame('issued', $invoice->status);
        $this->assertNotNull($invoice->journal_entry_id);

        $entry = JournalEntry::findOrFail($invoice->journal_entry_id);
        $this->assertSame('posted', $entry->status);
        $this->assertSame(120000, (int) $entry->total_debit_poisha);
        $this->assertSame(120000, (int) $entry->total_credit_poisha);

        // Record a full payment with explicit allocation.
        $method = PaymentMethod::where('key', 'cash')->firstOrFail();
        $this->actingAs($admin)->post('/admin/payments', [
            'campus_id' => $this->campusA->id, 'method_id' => $method->id,
            'payer_name' => 'Parent', 'amount' => '1200.00',
            'allocations' => [['invoice_id' => $invoice->id, 'amount' => '1200.00']],
        ])->assertRedirect(route('admin.payments.index'));

        $payment = Payment::firstOrFail();
        $this->assertSame('verified', $payment->status);
        $this->assertSame(120000, (int) $payment->amount_poisha);

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame(120000, (int) $invoice->paid_poisha);
        $this->assertSame(0, (int) $invoice->balance_poisha);

        // Payment journal exists and is balanced.
        $payEntry = JournalEntry::where('source_type', 'payment')->where('source_id', $payment->id)->firstOrFail();
        $this->assertSame($payEntry->total_debit_poisha, $payEntry->total_credit_poisha);
        $this->assertTrue(JournalLine::where('entry_id', $payEntry->id)->count() >= 2);
    }

    public function test_partial_payment_marks_invoice_partial(): void
    {
        $admin = $this->userWithPermissions(
            ['fees.view', 'fees.manage', 'invoices.view', 'invoices.manage', 'payments.view', 'payments.manage'],
            $this->campusA->id
        );
        $enrollment = $this->makeEnrollment($this->campusA->id, 'S-PART');
        [$structure] = $this->makeActiveStructure($this->campusA->id);
        $assignment = StudentFeeAssignment::create([
            'enrollment_id' => $enrollment->id, 'structure_id' => $structure->id,
            'effective_from' => '2026-01-01',
        ]);

        $this->actingAs($admin)->post('/admin/invoices', [
            'enrollment_id' => $enrollment->id, 'fee_assignment_id' => $assignment->id,
        ]);
        $invoice = Invoice::firstOrFail();
        $this->actingAs($admin)->post("/admin/invoices/{$invoice->id}/issue");

        // No explicit allocations → auto-allocate oldest-first for ৳500.
        $method = PaymentMethod::where('key', 'bkash')->firstOrFail();
        $this->actingAs($admin)->post('/admin/payments', [
            'campus_id' => $this->campusA->id, 'method_id' => $method->id,
            'amount' => '500.00',
        ]);

        $invoice->refresh();
        $this->assertSame('partial', $invoice->status);
        $this->assertSame(50000, (int) $invoice->paid_poisha);
        $this->assertSame(70000, (int) $invoice->balance_poisha);
    }

    public function test_finance_routes_require_permissions(): void
    {
        $viewer = $this->userWithPermissions([], $this->campusA->id);

        $this->actingAs($viewer)->get('/admin/fee-types')->assertForbidden();
        $this->actingAs($viewer)->get('/admin/invoices')->assertForbidden();
        $this->actingAs($viewer)->get('/admin/payments')->assertForbidden();

        $finance = $this->userWithPermissions(['fees.view', 'invoices.view', 'payments.view'], $this->campusA->id);
        $this->actingAs($finance)->get('/admin/fee-types')->assertOk();
        $this->actingAs($finance)->get('/admin/invoices')->assertOk();
        $this->actingAs($finance)->get('/admin/payments')->assertOk();
        // Manage actions are gated separately.
        $this->actingAs($finance)->post('/admin/payments', [
            'campus_id' => $this->campusA->id, 'method_id' => PaymentMethod::first()->id,
            'amount' => '10.00',
        ])->assertForbidden();
    }

    public function test_journals_and_reports_render(): void
    {
        $admin = $this->userWithPermissions(
            ['fees.view', 'fees.manage', 'invoices.view', 'invoices.manage',
                'payments.view', 'payments.manage', 'accounts.view'],
            $this->campusA->id
        );
        $enrollment = $this->makeEnrollment($this->campusA->id, 'S-RPT');
        [$structure] = $this->makeActiveStructure($this->campusA->id);
        $assignment = StudentFeeAssignment::create([
            'enrollment_id' => $enrollment->id, 'structure_id' => $structure->id,
            'effective_from' => '2026-01-01',
        ]);

        $this->actingAs($admin)->post('/admin/invoices', [
            'enrollment_id' => $enrollment->id, 'fee_assignment_id' => $assignment->id,
        ]);
        $invoice = Invoice::firstOrFail();
        $this->actingAs($admin)->post("/admin/invoices/{$invoice->id}/issue");
        $this->actingAs($admin)->post('/admin/payments', [
            'campus_id' => $this->campusA->id,
            'method_id' => PaymentMethod::where('key', 'cash')->firstOrFail()->id,
            'amount' => '1200.00',
        ]);

        $this->actingAs($admin)->get('/admin/journals')->assertOk();
        $entry = JournalEntry::firstOrFail();
        $this->actingAs($admin)->get("/admin/journals/{$entry->id}")->assertOk();
        $this->actingAs($admin)->get('/admin/reports/trial-balance')->assertOk();
        $this->actingAs($admin)->get('/admin/reports/ledger?account=1000')->assertOk();
        $this->actingAs($admin)->get('/admin/reports/cashbook')->assertOk();

        // Trial balance totals balance.
        $response = $this->actingAs($admin)->get('/admin/reports/trial-balance');
        $response->assertSee('Balanced');
    }

    public function test_reports_require_accounts_permission(): void
    {
        $finance = $this->userWithPermissions(['fees.view', 'invoices.view', 'payments.view'], $this->campusA->id);

        $this->actingAs($finance)->get('/admin/journals')->assertForbidden();
        $this->actingAs($finance)->get('/admin/reports/trial-balance')->assertForbidden();
    }

    public function test_payroll_run_calculate_approve_pay(): void
    {
        $admin = $this->userWithPermissions(
            ['payroll.view', 'payroll.manage', 'accounts.view'], $this->campusA->id
        );
        $this->seed(FinanceSeeder::class);

        // Employee with salary structure + assignment covering the period.
        $employee = \App\Models\Employee::create([
            'campus_id' => $this->campusA->id, 'employee_no' => 'E-1', 'status' => 'active',
        ]);
        $structure = \App\Models\SalaryStructure::create([
            'campus_id' => $this->campusA->id, 'code' => 'SS1', 'name_en' => 'Standard', 'status' => 'active',
        ]);
        $structure->components()->create([
            'code' => 'HOUSE', 'name_en' => 'House Rent', 'type' => 'earning',
            'calc_method' => 'percent_of_basic', 'percent_bp' => 5000, 'is_taxable' => true,
        ]);
        $structure->components()->create([
            'code' => 'TAX', 'name_en' => 'Tax', 'type' => 'deduction',
            'calc_method' => 'fixed', 'amount_poisha' => 10000, 'is_taxable' => true,
        ]);
        \App\Models\EmployeeSalaryAssignment::create([
            'employee_id' => $employee->id, 'structure_id' => $structure->id,
            'base_poisha' => 300000, 'effective_from' => '2026-01-01',
        ]);

        $this->actingAs($admin)->post('/admin/payroll/periods', [
            'name' => '2026-01', 'kind' => 'monthly', 'starts_on' => '2026-01-01', 'ends_on' => '2026-01-31',
        ])->assertRedirect(route('admin.payroll.index'));
        $period = \App\Models\PayrollPeriod::firstOrFail();

        $this->actingAs($admin)->post("/admin/payroll/periods/{$period->id}/generate", [
            'campus_id' => $this->campusA->id,
        ])->assertRedirect();

        $run = \App\Models\PayrollRun::firstOrFail();
        $this->assertSame('draft', $run->status);
        $item = $run->items()->with('components')->firstOrFail();
        // gross = 3000 basic + 1500 house rent (50% of basic) = 4500 BDT
        $this->assertSame(450000, (int) $item->gross_poisha);
        $this->assertSame(10000, (int) $item->deduction_poisha);
        $this->assertSame(440000, (int) $item->net_poisha);

        $this->actingAs($admin)->get("/admin/payroll/{$run->id}")->assertOk();
        $this->actingAs($admin)->post("/admin/payroll/{$run->id}/approve")->assertRedirect();
        $this->assertSame('approved', $run->fresh()->status);

        $method = PaymentMethod::where('key', 'bank_transfer')->firstOrFail();
        $this->actingAs($admin)->post("/admin/payroll/{$run->id}/pay", [
            'method_id' => $method->id, 'paid_on' => '2026-02-05',
        ])->assertRedirect();

        $this->assertSame('paid', $run->fresh()->status);
        $this->assertSame('paid', $item->fresh()->status);
        $this->assertDatabaseHas('salary_payments', ['payroll_item_id' => $item->id]);
        $this->assertDatabaseHas('journal_entries', ['source_type' => 'payroll_run', 'source_id' => $run->id]);
    }

    public function test_expense_approve_pay_and_income_post_journals(): void
    {
        $admin = $this->userWithPermissions(['accounts.view', 'accounts.manage'], $this->campusA->id);
        $this->seed(FinanceSeeder::class);

        // Chart of accounts page + create account.
        $this->actingAs($admin)->get('/admin/accounts')->assertOk();
        $this->actingAs($admin)->post('/admin/accounts', [
            'code' => '5900', 'name_en' => 'Misc Expenses', 'type' => 'expense', 'is_postable' => '1',
        ])->assertRedirect(route('admin.accounts.index'));

        // Expense: record → approve → pay.
        $this->actingAs($admin)->post('/admin/expenses', [
            'campus_id' => $this->campusA->id, 'expense_date' => '2026-02-01',
            'payee' => 'Stationery', 'amount' => '2500.00', 'payment_method' => 'cash',
        ])->assertRedirect(route('admin.expenses.index'));
        $expense = \App\Models\Expense::firstOrFail();
        $this->assertSame('pending', $expense->status);

        $this->actingAs($admin)->post("/admin/expenses/{$expense->id}/decide", ['decision' => 'approved'])
            ->assertRedirect();
        $this->assertSame('approved', $expense->fresh()->status);
        $this->assertDatabaseHas('financial_approvals', ['subject_id' => $expense->id, 'decision' => 'approved']);

        // Cannot pay before approval path is respected — pay now.
        $this->actingAs($admin)->post("/admin/expenses/{$expense->id}/pay")->assertRedirect();
        $expense->refresh();
        $this->assertSame('paid', $expense->status);
        $this->assertNotNull($expense->journal_entry_id);
        $entry = JournalEntry::findOrFail($expense->journal_entry_id);
        $this->assertSame(250000, (int) $entry->total_debit_poisha);

        // Income record posts Dr cash / Cr income account.
        $incomeAccount = ChartOfAccount::where('code', '4100')->firstOrFail();
        $this->actingAs($admin)->post('/admin/income', [
            'campus_id' => $this->campusA->id, 'account_id' => $incomeAccount->id,
            'income_date' => '2026-02-02', 'source' => 'Rent', 'amount' => '10000.00',
            'payment_method' => 'bank_transfer',
        ])->assertRedirect(route('admin.income.index'));
        $income = \App\Models\IncomeRecord::firstOrFail();
        $this->assertNotNull($income->journal_entry_id);
        $this->assertSame(1000000, (int) JournalEntry::findOrFail($income->journal_entry_id)->total_debit_poisha);

        $this->actingAs($admin)->get('/admin/expenses')->assertOk();
        $this->actingAs($admin)->get('/admin/income')->assertOk();
    }

    public function test_scholarship_application_approval_creates_award(): void
    {
        $admin = $this->userWithPermissions(['fees.view', 'fees.manage'], $this->campusA->id);
        $enrollment = $this->makeEnrollment($this->campusA->id, 'S-SCH');

        $this->actingAs($admin)->post('/admin/scholarships', [
            'name_en' => 'Merit Scholarship', 'criteria' => 'merit',
            'percent' => '25', 'status' => 'active',
        ])->assertRedirect(route('admin.scholarships.index'));
        $scholarship = \App\Models\Scholarship::firstOrFail();
        $this->assertSame(2500, (int) $scholarship->percent_bp);

        $this->actingAs($admin)->post('/admin/scholarship-applications', [
            'scholarship_id' => $scholarship->id, 'student_id' => $enrollment->student_id,
        ])->assertRedirect();
        $application = \App\Models\ScholarshipApplication::firstOrFail();

        $this->actingAs($admin)->post("/admin/scholarship-applications/{$application->id}/decide", [
            'decision' => 'approved',
        ])->assertRedirect();

        $this->assertSame('approved', $application->fresh()->status);
        $this->assertDatabaseHas('student_scholarships', [
            'enrollment_id' => $enrollment->id, 'scholarship_id' => $scholarship->id, 'percent_bp' => 2500,
        ]);

        // Discount rule.
        $this->actingAs($admin)->post('/admin/discount-rules', [
            'name_en' => 'Sibling 10%', 'percent' => '10', 'criteria' => 'sibling_count',
        ])->assertRedirect();
        $this->assertDatabaseHas('discount_rules', ['name_en' => 'Sibling 10%', 'percent_bp' => 1000]);
    }

    public function test_late_fee_adds_invoice_item_for_overdue_invoice(): void
    {
        $admin = $this->userWithPermissions(
            ['fees.view', 'fees.manage', 'invoices.view', 'invoices.manage'], $this->campusA->id
        );
        $enrollment = $this->makeEnrollment($this->campusA->id, 'S-LATE');
        [$structure] = $this->makeActiveStructure($this->campusA->id);
        $assignment = StudentFeeAssignment::create([
            'enrollment_id' => $enrollment->id, 'structure_id' => $structure->id,
            'effective_from' => '2026-01-01',
        ]);

        $this->actingAs($admin)->post('/admin/invoices', [
            'enrollment_id' => $enrollment->id, 'fee_assignment_id' => $assignment->id,
            'due_date' => now()->subDays(10)->toDateString(),
        ]);
        $invoice = Invoice::firstOrFail();
        $this->actingAs($admin)->post("/admin/invoices/{$invoice->id}/issue");

        $this->actingAs($admin)->post("/admin/invoices/{$invoice->id}/late-fee", ['amount' => '100.00'])
            ->assertRedirect(route('admin.invoices.show', $invoice));

        $invoice->refresh();
        $this->assertSame(130000, (int) $invoice->total_poisha);
        $this->assertSame(130000, (int) $invoice->balance_poisha);
        $this->assertSame(2, $invoice->items()->count());
    }

    public function test_finance_settings_drive_due_date_late_fee_and_receipt_prefix(): void
    {
        $admin = $this->userWithPermissions(
            ['fees.view', 'fees.manage', 'invoices.view', 'invoices.manage', 'payments.view', 'payments.manage'],
            $this->campusA->id
        );
        $enrollment = $this->makeEnrollment($this->campusA->id, 'S-CFG');
        [$structure] = $this->makeActiveStructure($this->campusA->id);
        $assignment = StudentFeeAssignment::create([
            'enrollment_id' => $enrollment->id, 'structure_id' => $structure->id,
            'effective_from' => '2026-01-01',
        ]);

        foreach ([
            'finance_invoice_due_days' => '30',
            'finance_late_fee_percent' => '10',
            'finance_receipt_prefix' => 'RCV',
        ] as $key => $value) {
            InstitutionSetting::create([
                'institution_id' => $this->institution->id, 'key' => $key, 'value' => $value,
            ]);
        }

        // No due_date submitted → default from finance_invoice_due_days.
        $this->actingAs($admin)->post('/admin/invoices', [
            'enrollment_id' => $enrollment->id, 'fee_assignment_id' => $assignment->id,
        ]);
        $invoice = Invoice::firstOrFail();
        $this->assertSame(now()->addDays(30)->toDateString(), $invoice->due_date?->toDateString());

        $this->actingAs($admin)->post("/admin/invoices/{$invoice->id}/issue");
        $invoice->update(['due_date' => now()->subDay()->toDateString()]);

        // Blank amount → auto late fee = 10% of 120000 poisha balance.
        $this->actingAs($admin)->post("/admin/invoices/{$invoice->id}/late-fee", [])
            ->assertRedirect(route('admin.invoices.show', $invoice));
        $this->assertSame(132000, (int) $invoice->fresh()->total_poisha);

        // Receipt numbers use the configured prefix.
        $method = PaymentMethod::where('key', 'cash')->firstOrFail();
        $this->actingAs($admin)->post('/admin/payments', [
            'campus_id' => $this->campusA->id, 'method_id' => $method->id,
            'payer_name' => 'Parent', 'amount' => '500.00',
            'allocations' => [['invoice_id' => $invoice->id, 'amount' => '500.00']],
        ])->assertRedirect(route('admin.payments.index'));

        $this->assertStringStartsWith('RCV-', Payment::firstOrFail()->receipt_no);
    }

    public function test_expense_auto_approves_below_threshold(): void
    {
        $admin = $this->userWithPermissions(['accounts.view', 'accounts.manage'], $this->campusA->id);

        InstitutionSetting::create([
            'institution_id' => $this->institution->id,
            'key' => 'finance_expense_approval_threshold', 'value' => '100000', // ৳1,000
        ]);

        $this->actingAs($admin)->post('/admin/expenses', [
            'campus_id' => $this->campusA->id, 'expense_date' => '2026-02-01',
            'description' => 'Small expense', 'amount' => '500.00',
        ])->assertRedirect();

        $small = \App\Models\Expense::where('description', 'Small expense')->firstOrFail();
        $this->assertSame('approved', $small->status);

        $this->actingAs($admin)->post('/admin/expenses', [
            'campus_id' => $this->campusA->id, 'expense_date' => '2026-02-01',
            'description' => 'Large expense', 'amount' => '2000.00',
        ])->assertRedirect();

        $large = \App\Models\Expense::where('description', 'Large expense')->firstOrFail();
        $this->assertSame('pending', $large->status);
    }

    public function test_partial_payments_can_be_disabled(): void
    {
        $admin = $this->userWithPermissions(
            ['fees.view', 'fees.manage', 'invoices.view', 'invoices.manage', 'payments.view', 'payments.manage'],
            $this->campusA->id
        );
        $enrollment = $this->makeEnrollment($this->campusA->id, 'S-NOPART');
        [$structure] = $this->makeActiveStructure($this->campusA->id);
        $assignment = StudentFeeAssignment::create([
            'enrollment_id' => $enrollment->id, 'structure_id' => $structure->id,
            'effective_from' => '2026-01-01',
        ]);

        InstitutionSetting::create([
            'institution_id' => $this->institution->id,
            'key' => 'finance_allow_partial_payment', 'value' => '0',
        ]);

        $this->actingAs($admin)->post('/admin/invoices', [
            'enrollment_id' => $enrollment->id, 'fee_assignment_id' => $assignment->id,
        ]);
        $invoice = Invoice::firstOrFail();
        $this->actingAs($admin)->post("/admin/invoices/{$invoice->id}/issue");

        $method = PaymentMethod::where('key', 'cash')->firstOrFail();
        // ৳500 against a ৳1,200 invoice → partial → rejected.
        $this->actingAs($admin)->post('/admin/payments', [
            'campus_id' => $this->campusA->id, 'method_id' => $method->id,
            'amount' => '500.00',
            'allocations' => [['invoice_id' => $invoice->id, 'amount' => '500.00']],
        ])->assertStatus(422);

        $this->assertSame(0, Payment::count());

        // Full settlement still works.
        $this->actingAs($admin)->post('/admin/payments', [
            'campus_id' => $this->campusA->id, 'method_id' => $method->id,
            'amount' => '1200.00',
            'allocations' => [['invoice_id' => $invoice->id, 'amount' => '1200.00']],
        ])->assertRedirect(route('admin.payments.index'));
        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_salary_structure_and_employee_hr_records(): void
    {
        $admin = $this->userWithPermissions(
            ['employees.view', 'employees.manage', 'payroll.view', 'payroll.manage'], $this->campusA->id
        );

        // Salary structure with components.
        $this->actingAs($admin)->post('/admin/salary-structures', [
            'code' => 'STD', 'name_en' => 'Standard', 'status' => 'active',
            'components' => [
                ['code' => 'BASIC', 'name_en' => 'Basic', 'type' => 'earning', 'calc_method' => 'fixed', 'amount' => '1000'],
                ['code' => 'TAX', 'name_en' => 'Tax', 'type' => 'deduction', 'calc_method' => 'percent_of_basic', 'percent' => '5'],
            ],
        ])->assertRedirect(route('admin.salary-structures.index'));
        $structure = \App\Models\SalaryStructure::firstOrFail();
        $this->assertSame(2, $structure->components()->count());
        $this->assertSame(100000, (int) $structure->components()->where('code', 'BASIC')->first()->amount_poisha);
        $this->assertSame(500, (int) $structure->components()->where('code', 'TAX')->first()->percent_bp);

        // Employee HR records.
        $employee = \App\Models\Employee::create([
            'campus_id' => $this->campusA->id, 'employee_no' => 'E-HR', 'status' => 'active',
        ]);
        $this->actingAs($admin)->get("/admin/employees/{$employee->id}")->assertOk();

        $this->actingAs($admin)->post("/admin/employees/{$employee->id}/contracts", [
            'contract_type' => 'permanent', 'starts_on' => '2026-01-01', 'status' => 'active',
            'salary_structure_id' => $structure->id,
        ])->assertRedirect(route('admin.employees.show', $employee));

        $this->actingAs($admin)->post("/admin/employees/{$employee->id}/salary-assignments", [
            'structure_id' => $structure->id, 'base' => '30000.00', 'effective_from' => '2026-01-01',
        ])->assertRedirect();
        $this->assertDatabaseHas('employee_salary_assignments', [
            'employee_id' => $employee->id, 'base_poisha' => 3000000,
        ]);

        $this->actingAs($admin)->post("/admin/employees/{$employee->id}/documents", [
            'doc_type' => 'NID', 'title' => 'National ID', 'expires_on' => '2030-01-01',
        ])->assertRedirect();

        $this->actingAs($admin)->post("/admin/employees/{$employee->id}/clearances", [
            'item' => 'Library books',
        ])->assertRedirect();
        $clearance = \App\Models\EmployeeClearance::firstOrFail();
        $this->actingAs($admin)->post("/admin/employee-clearances/{$clearance->id}/decide", ['status' => 'cleared'])
            ->assertRedirect();
        $this->assertSame('cleared', $clearance->fresh()->status);
    }

    public function test_refund_workflow_posts_reversal_journal(): void
    {
        $admin = $this->userWithPermissions(
            ['fees.view', 'fees.manage', 'invoices.view', 'invoices.manage',
                'payments.view', 'payments.manage', 'payments.refund'], $this->campusA->id
        );
        $this->seed(FinanceSeeder::class);

        $enrollment = $this->makeEnrollment($this->campusA->id, 'S-REF');
        [$structure] = $this->makeActiveStructure($this->campusA->id);
        $assignment = StudentFeeAssignment::create([
            'enrollment_id' => $enrollment->id, 'structure_id' => $structure->id,
            'effective_from' => '2026-01-01',
        ]);
        $this->actingAs($admin)->post('/admin/invoices', [
            'enrollment_id' => $enrollment->id, 'fee_assignment_id' => $assignment->id,
        ]);
        $invoice = Invoice::firstOrFail();
        $this->actingAs($admin)->post("/admin/invoices/{$invoice->id}/issue");
        $method = PaymentMethod::where('key', 'cash')->firstOrFail();
        $this->actingAs($admin)->post('/admin/payments', [
            'campus_id' => $this->campusA->id, 'method_id' => $method->id, 'amount' => '1200.00',
        ]);
        $payment = Payment::firstOrFail();

        // Request → approve → process.
        $this->actingAs($admin)->post('/admin/refunds', [
            'payment_id' => $payment->id, 'amount' => '500.00', 'reason' => 'Overpayment',
        ])->assertRedirect(route('admin.refunds.index'));
        $refund = \App\Models\Refund::firstOrFail();
        $this->assertSame('requested', $refund->status);

        // Refund exceeding the payment amount is rejected.
        $this->actingAs($admin)->post('/admin/refunds', [
            'payment_id' => $payment->id, 'amount' => '1300.00',
        ])->assertStatus(422);
        $this->assertSame(1, \App\Models\Refund::count());

        $this->actingAs($admin)->post("/admin/refunds/{$refund->id}/decide", ['decision' => 'approved'])
            ->assertRedirect();
        $this->actingAs($admin)->post("/admin/refunds/{$refund->id}/process")
            ->assertRedirect(route('admin.refunds.index'));

        $this->assertSame('processed', $refund->fresh()->status);
        $this->assertSame('verified', $payment->fresh()->status); // partial refund
        $entry = JournalEntry::where('source_type', 'refund')->where('source_id', $refund->id)->firstOrFail();
        $this->assertSame(50000, (int) $entry->total_debit_poisha);

        $this->actingAs($admin)->get('/admin/refunds')->assertOk();
    }

    public function test_bank_register_transactions_and_reconciliation(): void
    {
        $admin = $this->userWithPermissions(['accounts.view', 'accounts.manage'], $this->campusA->id);
        $this->seed(FinanceSeeder::class);

        $bankAccount = ChartOfAccount::where('code', '1100')->firstOrFail();
        $this->actingAs($admin)->post('/admin/registers/banks', [
            'campus_id' => $this->campusA->id, 'account_id' => $bankAccount->id,
            'bank_name' => 'Dutch-Bangla', 'account_no' => '12345',
        ])->assertRedirect(route('admin.registers.index'));
        $bank = \App\Models\BankAccount::firstOrFail();

        $this->actingAs($admin)->get('/admin/registers')->assertOk();
        $this->actingAs($admin)->get("/admin/registers/banks/{$bank->id}")->assertOk();

        $this->actingAs($admin)->post("/admin/registers/banks/{$bank->id}/transactions", [
            'txn_date' => '2026-02-01', 'description' => 'Deposit', 'debit' => '10000.00',
        ])->assertRedirect();
        // Both sides filled → rejected.
        $this->actingAs($admin)->post("/admin/registers/banks/{$bank->id}/transactions", [
            'txn_date' => '2026-02-02', 'debit' => '100', 'credit' => '100',
        ])->assertStatus(422);

        $this->actingAs($admin)->post("/admin/registers/banks/{$bank->id}/reconciliations", [
            'reconciled_on' => '2026-02-28', 'statement_balance' => '10000.00',
        ])->assertRedirect();
        $this->assertDatabaseHas('bank_reconciliations', ['bank_account_id' => $bank->id]);
    }

    public function test_expense_categories_crud_and_in_use_delete_block(): void
    {
        $admin = $this->userWithPermissions(['accounts.view', 'accounts.manage'], $this->campusA->id);
        $this->seed(FinanceSeeder::class);

        $this->actingAs($admin)->post('/admin/expense-categories', [
            'name_en' => 'Utilities', 'name_bn' => 'ইউটিলিটি', 'campus_id' => $this->campusA->id,
        ])->assertRedirect(route('admin.expenses.index'));
        $category = \App\Models\ExpenseCategory::firstOrFail();
        $this->assertSame($this->campusA->id, $category->campus_id);

        // Cross-campus category is denied.
        $this->actingAs($admin)->post('/admin/expense-categories', [
            'name_en' => 'Sneaky', 'campus_id' => $this->campusB->id,
        ])->assertStatus(403);

        // Record an expense against it, approve, pay, then delete is blocked.
        $this->actingAs($admin)->post('/admin/expenses', [
            'campus_id' => $this->campusA->id, 'category_id' => $category->id,
            'expense_date' => '2026-02-01', 'amount' => '500.00', 'payment_method' => 'cash',
        ])->assertRedirect();
        $expense = \App\Models\Expense::firstOrFail();
        $this->actingAs($admin)->post("/admin/expenses/{$expense->id}/decide", ['decision' => 'approved']);
        $this->actingAs($admin)->post("/admin/expenses/{$expense->id}/pay");
        $this->assertSame('paid', $expense->fresh()->status);
        $this->assertNotNull($expense->fresh()->journal_entry_id);

        $this->actingAs($admin)->delete("/admin/expense-categories/{$category->id}")->assertStatus(422);

        // A fresh unused category can be deleted.
        $this->actingAs($admin)->post('/admin/expense-categories', ['name_en' => 'Temp']);
        $temp = \App\Models\ExpenseCategory::where('name_en', 'Temp')->firstOrFail();
        $this->actingAs($admin)->delete("/admin/expense-categories/{$temp->id}")->assertRedirect();

        $this->actingAs($admin)->get('/admin/expenses')->assertOk();
    }

    public function test_journal_rejects_unbalanced_entry(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        app(\App\Services\JournalService::class)->post([
            ['account_id' => ChartOfAccount::where('code', '1000')->first()->id, 'debit_poisha' => 100],
        ], ['institution_id' => $this->institution->id]);
    }
}
