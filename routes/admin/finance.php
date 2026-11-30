<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\EmployeeHrController;
use App\Http\Controllers\Admin\FeeAssignmentController;
use App\Http\Controllers\Admin\FeeStructureController;
use App\Http\Controllers\Admin\FeeTypeController;
use App\Http\Controllers\Admin\FinanceOpsController;
use App\Http\Controllers\Admin\FinanceReportController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\JournalController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PayrollController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\RegisterController;
use App\Http\Controllers\Admin\SalaryStructureController;
use App\Http\Controllers\Admin\ScholarshipController;
        // Finance: fees, invoices, payments (Phase 6). Manage routes first so
        // /create paths are not captured by wildcards.
        Route::middleware('permission:fees.manage')->group(function () {
            Route::post('/fee-types/categories', [FeeTypeController::class, 'storeCategory'])->name('fee-types.categories.store');
            Route::delete('/fee-types/categories/{feeCategory}', [FeeTypeController::class, 'destroyCategory'])->name('fee-types.categories.destroy');
            Route::post('/fee-types', [FeeTypeController::class, 'storeType'])->name('fee-types.store');
            Route::put('/fee-types/{feeType}', [FeeTypeController::class, 'updateType'])->name('fee-types.update');
            Route::delete('/fee-types/{feeType}', [FeeTypeController::class, 'destroyType'])->name('fee-types.destroy');

            Route::get('/fee-structures/create', [FeeStructureController::class, 'create'])->name('fee-structures.create');
            Route::post('/fee-structures', [FeeStructureController::class, 'store'])->name('fee-structures.store');
            Route::get('/fee-structures/{feeStructure}/edit', [FeeStructureController::class, 'edit'])->name('fee-structures.edit');
            Route::put('/fee-structures/{feeStructure}', [FeeStructureController::class, 'update'])->name('fee-structures.update');
            Route::delete('/fee-structures/{feeStructure}', [FeeStructureController::class, 'destroy'])->name('fee-structures.destroy');

            Route::post('/fee-assignments', [FeeAssignmentController::class, 'store'])->name('fee-assignments.store');
            Route::delete('/fee-assignments/{studentFeeAssignment}', [FeeAssignmentController::class, 'destroy'])->name('fee-assignments.destroy');
            Route::post('/fee-adjustments', [FeeAssignmentController::class, 'storeAdjustment'])->name('fee-adjustments.store');

            Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
            Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
            Route::post('/invoices/{invoice}/issue', [InvoiceController::class, 'issue'])->name('invoices.issue');
            Route::post('/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel');
            Route::post('/invoices/{invoice}/late-fee', [InvoiceController::class, 'lateFee'])->name('invoices.late-fee');

            Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
            Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
        });
        Route::middleware('permission:fees.view')->group(function () {
            Route::get('/fee-types', [FeeTypeController::class, 'index'])->name('fee-types.index');
            Route::get('/fee-structures', [FeeStructureController::class, 'index'])->name('fee-structures.index');
            Route::get('/fee-assignments', [FeeAssignmentController::class, 'index'])->name('fee-assignments.index');
        });
        Route::middleware('permission:invoices.view')->group(function () {
            Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
            Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        });
        Route::middleware('permission:payments.view')->group(function () {
            Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        });
        Route::middleware('permission:accounts.view')->group(function () {
            Route::get('/journals', [JournalController::class, 'index'])->name('journals.index');
            Route::get('/journals/{journalEntry}', [JournalController::class, 'show'])->name('journals.show');
            Route::get('/reports/trial-balance', [FinanceReportController::class, 'trialBalance'])->name('reports.trial-balance');
            Route::get('/reports/ledger', [FinanceReportController::class, 'ledger'])->name('reports.ledger');
            Route::get('/reports/cashbook', [FinanceReportController::class, 'cashbook'])->name('reports.cashbook');
            Route::get('/accounts', [FinanceOpsController::class, 'accounts'])->name('accounts.index');
            Route::get('/expenses', [FinanceOpsController::class, 'expenses'])->name('expenses.index');
            Route::get('/income', [FinanceOpsController::class, 'income'])->name('income.index');
        });
        Route::middleware('permission:accounts.manage')->group(function () {
            Route::post('/accounts', [FinanceOpsController::class, 'storeAccount'])->name('accounts.store');
            Route::post('/expenses', [FinanceOpsController::class, 'storeExpense'])->name('expenses.store');
            Route::post('/expense-categories', [FinanceOpsController::class, 'storeExpenseCategory'])->name('expense-categories.store');
            Route::delete('/expense-categories/{expenseCategory}', [FinanceOpsController::class, 'destroyExpenseCategory'])->name('expense-categories.destroy');
            Route::post('/expenses/{expense}/decide', [FinanceOpsController::class, 'decideExpense'])->name('expenses.decide');
            Route::post('/expenses/{expense}/pay', [FinanceOpsController::class, 'payExpense'])->name('expenses.pay');
            Route::post('/income', [FinanceOpsController::class, 'storeIncome'])->name('income.store');
        });
        Route::middleware('permission:fees.manage')->group(function () {
            Route::post('/scholarships', [ScholarshipController::class, 'store'])->name('scholarships.store');
            Route::put('/scholarships/{scholarship}', [ScholarshipController::class, 'update'])->name('scholarships.update');
            Route::delete('/scholarships/{scholarship}', [ScholarshipController::class, 'destroy'])->name('scholarships.destroy');
            Route::post('/scholarship-applications', [ScholarshipController::class, 'storeApplication'])->name('scholarship-applications.store');
            Route::post('/scholarship-applications/{application}/decide', [ScholarshipController::class, 'decideApplication'])->name('scholarship-applications.decide');
            Route::post('/student-scholarships', [ScholarshipController::class, 'storeAward'])->name('student-scholarships.store');
            Route::delete('/student-scholarships/{studentScholarship}', [ScholarshipController::class, 'destroyAward'])->name('student-scholarships.destroy');
            Route::post('/discount-rules', [ScholarshipController::class, 'storeRule'])->name('discount-rules.store');
            Route::delete('/discount-rules/{discountRule}', [ScholarshipController::class, 'destroyRule'])->name('discount-rules.destroy');
        });
        Route::middleware('permission:fees.view')->group(function () {
            Route::get('/scholarships', [ScholarshipController::class, 'index'])->name('scholarships.index');
        });
        Route::middleware('permission:payroll.view')->group(function () {
            Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
            Route::get('/payroll/{payrollRun}', [PayrollController::class, 'show'])->name('payroll.show');
        });
        Route::middleware('permission:payroll.manage')->group(function () {
            Route::post('/payroll/periods', [PayrollController::class, 'storePeriod'])->name('payroll.periods.store');
            Route::post('/payroll/periods/{payrollPeriod}/generate', [PayrollController::class, 'generate'])->name('payroll.generate');
            Route::post('/payroll/{payrollRun}/recalculate', [PayrollController::class, 'recalculate'])->name('payroll.recalculate');
            Route::post('/payroll/{payrollRun}/approve', [PayrollController::class, 'approve'])->name('payroll.approve');
            Route::post('/payroll/{payrollRun}/pay', [PayrollController::class, 'pay'])->name('payroll.pay');

            Route::get('/salary-structures', [SalaryStructureController::class, 'index'])->name('salary-structures.index');
            Route::get('/salary-structures/create', [SalaryStructureController::class, 'create'])->name('salary-structures.create');
            Route::post('/salary-structures', [SalaryStructureController::class, 'store'])->name('salary-structures.store');
            Route::get('/salary-structures/{salaryStructure}/edit', [SalaryStructureController::class, 'edit'])->name('salary-structures.edit');
            Route::put('/salary-structures/{salaryStructure}', [SalaryStructureController::class, 'update'])->name('salary-structures.update');
            Route::delete('/salary-structures/{salaryStructure}', [SalaryStructureController::class, 'destroy'])->name('salary-structures.destroy');
        });
        Route::middleware('permission:employees.manage')->group(function () {
            Route::post('/employees/{employee}/contracts', [EmployeeHrController::class, 'storeContract'])->name('employees.contracts.store');
            Route::post('/employees/{employee}/salary-assignments', [EmployeeHrController::class, 'storeSalaryAssignment'])->name('employees.salary-assignments.store');
            Route::delete('/employee-salary-assignments/{assignment}', [EmployeeHrController::class, 'destroySalaryAssignment'])->name('employee-salary-assignments.destroy');
            Route::post('/employees/{employee}/documents', [EmployeeHrController::class, 'storeDocument'])->name('employees.documents.store');
            Route::post('/employees/{employee}/clearances', [EmployeeHrController::class, 'storeClearance'])->name('employees.clearances.store');
            Route::post('/employee-clearances/{clearance}/decide', [EmployeeHrController::class, 'decideClearance'])->name('employee-clearances.decide');
            Route::post('/employees/{employee}/leave-balances', [EmployeeHrController::class, 'storeLeaveBalance'])->name('employees.leave-balances.store');
        });
        Route::middleware('permission:payments.view')->group(function () {
            Route::get('/refunds', [RefundController::class, 'index'])->name('refunds.index');
        });
        Route::middleware('permission:payments.refund')->group(function () {
            Route::post('/refunds', [RefundController::class, 'store'])->name('refunds.store');
            Route::post('/refunds/{refund}/decide', [RefundController::class, 'decide'])->name('refunds.decide');
            Route::post('/refunds/{refund}/process', [RefundController::class, 'process'])->name('refunds.process');
        });
        Route::middleware('permission:accounts.view')->group(function () {
            Route::get('/registers', [RegisterController::class, 'index'])->name('registers.index');
            Route::get('/registers/banks/{bankAccount}', [RegisterController::class, 'show'])->name('registers.bank.show');
        });
        Route::middleware('permission:accounts.manage')->group(function () {
            Route::post('/registers/cash', [RegisterController::class, 'storeCash'])->name('registers.cash.store');
            Route::post('/registers/banks', [RegisterController::class, 'storeBank'])->name('registers.banks.store');
            Route::post('/registers/banks/{bankAccount}/transactions', [RegisterController::class, 'storeTransaction'])->name('registers.transactions.store');
            Route::post('/registers/banks/{bankAccount}/reconciliations', [RegisterController::class, 'storeReconciliation'])->name('registers.reconciliations.store');
        });
