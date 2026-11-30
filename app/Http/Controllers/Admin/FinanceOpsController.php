<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\ChartOfAccount;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialApproval;
use App\Models\IncomeRecord;
use App\Models\PaymentMethod;
use App\Services\CampusScopeService;
use App\Services\JournalService;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceOpsController extends Controller
{
    public function __construct(
        private CampusScopeService $scope,
        private JournalService $journal,
    ) {}

    // ---------- Chart of accounts ----------

    public function accounts(): View
    {
        $user = request()->user();
        $accounts = ChartOfAccount::where('institution_id', $user->institution_id)
            ->orderBy('code')->get();

        return view('admin.accounts.index', [
            'accounts' => $accounts,
            'types' => ['asset', 'liability', 'equity', 'income', 'expense'],
        ]);
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_bn' => ['nullable', 'string', 'max:160'],
            'type' => ['required', Rule::in(['asset', 'liability', 'equity', 'income', 'expense'])],
            'parent_id' => ['nullable', 'string', 'exists:chart_of_accounts,id'],
            'is_postable' => ['nullable', 'boolean'],
        ]);

        $account = ChartOfAccount::create($data + [
            'institution_id' => $request->user()->institution_id,
            'is_postable' => $request->boolean('is_postable', true),
            'is_active' => true,
        ]);

        Audit::record('account.create', $account, null, $account->only(['code', 'name_en', 'type']), null);

        return redirect()->route('admin.accounts.index')->with('status', 'Account created.');
    }

    // ---------- Expenses ----------

    public function expenses(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());

        return view('admin.expenses.index', [
            'expenses' => Expense::whereIn('campus_id', $campusIds)
                ->with(['campus:id,name_en', 'category'])
                ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
                ->orderByDesc('expense_date')->orderByDesc('created_at')
                ->paginate(25)->withQueryString(),
            'categories' => ExpenseCategory::where(fn ($q) => $q->whereNull('campus_id')->orWhereIn('campus_id', $campusIds))->orderBy('name_en')->get(),
            'campuses' => $this->campusOptions($campusIds),
        ]);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'campus_id' => ['required', 'string'],
            'category_id' => ['nullable', 'string', 'exists:expense_categories,id'],
            'expense_date' => ['required', 'date'],
            'payee' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['nullable', 'string', 'max:30'],
        ]);

        $this->assertCampusAllowed($data['campus_id']);

        $amountPoisha = Money::toPoisha($data['amount']);
        $threshold = Settings::int('finance_expense_approval_threshold', 0, $request->user()->institution_id);
        $autoApprove = $threshold > 0 && $amountPoisha <= $threshold;

        $expense = DB::transaction(function () use ($data, $amountPoisha, $autoApprove, $request) {
            $expense = Expense::create([
                'campus_id' => $data['campus_id'],
                'category_id' => ($data['category_id'] ?? null) ?: null,
                'expense_no' => $this->nextNo(Expense::class, 'expense_no', 'EXP', $data['campus_id']),
                'expense_date' => $data['expense_date'],
                'payee' => $data['payee'] ?? null,
                'description' => $data['description'] ?? null,
                'amount_poisha' => $amountPoisha,
                'payment_method' => $data['payment_method'] ?? null,
                'status' => $autoApprove ? 'approved' : 'pending',
                'approved_by' => $autoApprove ? $request->user()->id : null,
            ]);

            if ($autoApprove) {
                FinancialApproval::create([
                    'subject_type' => 'expense',
                    'subject_id' => $expense->id,
                    'approver_id' => $request->user()->id,
                    'decision' => 'approved',
                    'note' => 'Auto-approved: amount within approval threshold',
                ]);
            }

            return $expense;
        });

        Audit::record('expense.create', $expense, null, ['amount_poisha' => $expense->amount_poisha, 'auto_approved' => $autoApprove], $expense->campus_id);

        return redirect()->route('admin.expenses.index')->with('status', 'Expense recorded.');
    }

    public function storeExpenseCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'campus_id' => ['nullable', 'string'],
            'name_en' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
        ]);
        if (! empty($data['campus_id'])) {
            $this->assertCampusAllowed($data['campus_id']);
        }

        $category = ExpenseCategory::create([
            'campus_id' => $data['campus_id'] ?? null,
            'name_en' => $data['name_en'],
            'name_bn' => $data['name_bn'] ?? null,
        ]);

        Audit::record('expense_category.create', $category, null, $category->only(['name_en', 'campus_id']), $category->campus_id);

        return redirect()->route('admin.expenses.index')->with('status', 'Expense category created.');
    }

    public function destroyExpenseCategory(ExpenseCategory $expenseCategory): RedirectResponse
    {
        if ($expenseCategory->campus_id) {
            $this->assertCampusAllowed($expenseCategory->campus_id);
        }
        abort_if(Expense::where('category_id', $expenseCategory->id)->exists(), 422, 'Category is in use by expenses.');

        Audit::record('expense_category.delete', $expenseCategory, $expenseCategory->only(['name_en']), null, $expenseCategory->campus_id);
        $expenseCategory->delete();

        return redirect()->route('admin.expenses.index')->with('status', 'Expense category deleted.');
    }

    public function decideExpense(Request $request, Expense $expense): RedirectResponse
    {
        $this->assertCampusAllowed($expense->campus_id);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        abort_unless($expense->status === 'pending', 422, 'Expense already decided.');

        DB::transaction(function () use ($expense, $data, $request) {
            FinancialApproval::create([
                'subject_type' => 'expense',
                'subject_id' => $expense->id,
                'approver_id' => $request->user()->id,
                'decision' => $data['decision'],
                'note' => $data['note'] ?? null,
            ]);
            $expense->update([
                'status' => $data['decision'],
                'approved_by' => $data['decision'] === 'approved' ? $request->user()->id : null,
            ]);
        });

        Audit::record('expense.'.$data['decision'], $expense, ['status' => 'pending'], ['status' => $data['decision']], $expense->campus_id);

        return redirect()->route('admin.expenses.index')->with('status', 'Expense '.$data['decision'].'.');
    }

    public function payExpense(Request $request, Expense $expense): RedirectResponse
    {
        $this->assertCampusAllowed($expense->campus_id);
        abort_unless($expense->status === 'approved', 422, 'Expense must be approved before payment.');

        $user = $request->user();
        DB::transaction(function () use ($expense, $user) {
            $debit = $this->journal->accountByCode($user->institution_id, '5100'); // Administrative expenses
            $creditCode = ($expense->payment_method ?? 'cash') === 'cash' ? '1000' : '1100';
            $credit = $this->journal->accountByCode($user->institution_id, $creditCode);

            $entry = $this->journal->post([
                ['account_id' => $debit->id, 'debit_poisha' => (int) $expense->amount_poisha, 'campus_id' => $expense->campus_id, 'memo' => $expense->expense_no],
                ['account_id' => $credit->id, 'credit_poisha' => (int) $expense->amount_poisha, 'campus_id' => $expense->campus_id, 'memo' => 'Expense payment'],
            ], [
                'institution_id' => $user->institution_id,
                'source_type' => 'expense',
                'source_id' => $expense->id,
                'memo' => 'Expense '.$expense->expense_no.' '.($expense->payee ?? ''),
                'posted_by' => $user->id,
            ]);

            $expense->update(['status' => 'paid', 'journal_entry_id' => $entry->id]);
        });

        Audit::record('expense.pay', $expense, ['status' => 'approved'], ['status' => 'paid'], $expense->campus_id);

        return redirect()->route('admin.expenses.index')->with('status', 'Expense paid; journal posted.');
    }

    // ---------- Other income ----------

    public function income(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());

        return view('admin.income.index', [
            'records' => IncomeRecord::whereIn('campus_id', $campusIds)
                ->with('campus:id,name_en', 'account:id,code,name_en')
                ->orderByDesc('income_date')->orderByDesc('created_at')
                ->paginate(25)->withQueryString(),
            'campuses' => $this->campusOptions($campusIds),
            'accounts' => ChartOfAccount::where('institution_id', request()->user()->institution_id)
                ->where('type', 'income')->where('is_active', true)->where('is_postable', true)
                ->orderBy('code')->get(['id', 'code', 'name_en']),
            'methods' => PaymentMethod::where('is_active', true)->orderBy('key')->get(['id', 'key', 'name_en']),
        ]);
    }

    public function storeIncome(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'campus_id' => ['required', 'string'],
            'account_id' => ['required', 'string', 'exists:chart_of_accounts,id'],
            'income_date' => ['required', 'date'],
            'source' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'max:30'],
        ]);

        $this->assertCampusAllowed($data['campus_id']);
        $account = ChartOfAccount::findOrFail($data['account_id']);
        abort_unless($account->type === 'income', 422, 'Account must be an income account.');

        $user = $request->user();
        $record = DB::transaction(function () use ($data, $account, $user) {
            $record = IncomeRecord::create([
                'campus_id' => $data['campus_id'],
                'account_id' => $account->id,
                'income_no' => $this->nextNo(IncomeRecord::class, 'income_no', 'INC', $data['campus_id']),
                'income_date' => $data['income_date'],
                'source' => $data['source'] ?? null,
                'description' => $data['description'] ?? null,
                'amount_poisha' => Money::toPoisha($data['amount']),
            ]);

            $cashCode = ($data['payment_method'] ?? 'cash') === 'cash' ? '1000' : '1100';
            $cash = $this->journal->accountByCode($user->institution_id, $cashCode);
            $entry = $this->journal->post([
                ['account_id' => $cash->id, 'debit_poisha' => (int) $record->amount_poisha, 'campus_id' => $record->campus_id, 'memo' => $record->income_no],
                ['account_id' => $account->id, 'credit_poisha' => (int) $record->amount_poisha, 'campus_id' => $record->campus_id, 'memo' => 'Other income'],
            ], [
                'institution_id' => $user->institution_id,
                'source_type' => 'income_record',
                'source_id' => $record->id,
                'memo' => 'Income '.$record->income_no,
                'posted_by' => $user->id,
            ]);

            $record->update(['journal_entry_id' => $entry->id]);

            return $record;
        });

        Audit::record('income.create', $record, null, ['amount_poisha' => $record->amount_poisha], $record->campus_id);

        return redirect()->route('admin.income.index')->with('status', 'Income recorded; journal posted.');
    }

    private function nextNo(string $model, string $column, string $prefix, string $campusId): string
    {
        // Numbers are unique per (campus_id, no) — sequence per campus so
        // two campuses cannot mint the same document number.
        $full = $prefix.'-'.now()->format('Ym').'-';
        $query = $model::where($column, 'like', $full.'%');
        if ($campusId !== '') {
            $query->where('campus_id', $campusId);
        }
        $last = $query->orderByDesc($column)->lockForUpdate()->value($column);
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $full.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    private function assertCampusAllowed(string $campusId): void
    {
        $user = request()->user();
        abort_unless(
            $this->scope->canAccess($user, $campusId)
                && Campus::whereKey($campusId)->where('institution_id', $user->institution_id)->exists(),
            403
        );
    }

    private function scopedCampusIds($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id)->pluck('id');
    }

    private function campusOptions($campusIds)
    {
        return Campus::whereIn('id', $campusIds)->orderBy('code')->get(['id', 'code', 'name_en']);
    }
}
