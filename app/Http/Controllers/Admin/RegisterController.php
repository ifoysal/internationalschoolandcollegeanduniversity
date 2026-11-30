<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\BankReconciliation;
use App\Models\BankTransaction;
use App\Models\Campus;
use App\Models\CashAccount;
use App\Models\ChartOfAccount;
use App\Services\CampusScopeService;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());
        $user = request()->user();

        return view('admin.registers.index', [
            'cashAccounts' => CashAccount::whereIn('campus_id', $campusIds)->with(['campus:id,name_en', 'account:id,code,name_en'])->get(),
            'bankAccounts' => BankAccount::whereIn('campus_id', $campusIds)->with(['campus:id,name_en', 'account:id,code,name_en'])->get(),
            'campuses' => Campus::whereIn('id', $campusIds)->orderBy('code')->get(['id', 'code', 'name_en']),
            'ledgerAccounts' => ChartOfAccount::where('institution_id', $user->institution_id)
                ->where('type', 'asset')->where('is_active', true)->where('is_postable', true)
                ->orderBy('code')->get(['id', 'code', 'name_en', 'type']),
        ]);
    }

    public function storeCash(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'campus_id' => ['required', 'string'],
            'account_id' => ['required', 'string', 'exists:chart_of_accounts,id'],
            'name' => ['required', 'string', 'max:120'],
        ]);
        $this->assertCampusAllowed($data['campus_id']);

        $cash = CashAccount::create($data + ['status' => 'active']);
        Audit::record('cash_account.create', $cash, null, null, $cash->campus_id);

        return redirect()->route('admin.registers.index')->with('status', 'Cash account created.');
    }

    public function storeBank(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'campus_id' => ['required', 'string'],
            'account_id' => ['required', 'string', 'exists:chart_of_accounts,id'],
            'bank_name' => ['required', 'string', 'max:120'],
            'account_no' => ['nullable', 'string', 'max:60'],
            'branch' => ['nullable', 'string', 'max:120'],
        ]);
        $this->assertCampusAllowed($data['campus_id']);

        $bank = BankAccount::create($data + ['status' => 'active']);
        Audit::record('bank_account.create', $bank, null, null, $bank->campus_id);

        return redirect()->route('admin.registers.index')->with('status', 'Bank account created.');
    }

    public function show(BankAccount $bankAccount): View
    {
        $this->assertCampusAllowed($bankAccount->campus_id);
        $bankAccount->load(['campus:id,name_en', 'account:id,code,name_en']);

        $bookBalance = 0;
        $transactions = BankTransaction::where('bank_account_id', $bankAccount->id)
            ->orderBy('txn_date')->orderBy('created_at')->get()
            ->map(function ($t) use (&$bookBalance) {
                $bookBalance += (int) $t->debit_poisha - (int) $t->credit_poisha;
                $t->running_balance = $bookBalance;

                return $t;
            });

        return view('admin.registers.bank-show', [
            'bank' => $bankAccount,
            'transactions' => $transactions,
            'bookBalance' => $bookBalance,
            'reconciliations' => $bankAccount->reconciliations()->latest()->limit(20)->get(),
        ]);
    }

    public function storeTransaction(Request $request, BankAccount $bankAccount): RedirectResponse
    {
        $this->assertCampusAllowed($bankAccount->campus_id);
        $data = $request->validate([
            'txn_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
            'debit' => ['nullable', 'numeric', 'min:0'],
            'credit' => ['nullable', 'numeric', 'min:0'],
        ]);
        abort_if(empty($data['debit']) === empty($data['credit']), 422, 'Enter either debit or credit.');

        BankTransaction::create([
            'bank_account_id' => $bankAccount->id,
            'txn_date' => $data['txn_date'],
            'description' => $data['description'] ?? null,
            'debit_poisha' => ! empty($data['debit']) ? Money::toPoisha($data['debit']) : 0,
            'credit_poisha' => ! empty($data['credit']) ? Money::toPoisha($data['credit']) : 0,
        ]);

        Audit::record('bank_transaction.create', $bankAccount, null, null, $bankAccount->campus_id);

        return redirect()->route('admin.registers.bank.show', $bankAccount)->with('status', 'Transaction recorded.');
    }

    public function storeReconciliation(Request $request, BankAccount $bankAccount): RedirectResponse
    {
        $this->assertCampusAllowed($bankAccount->campus_id);
        $data = $request->validate([
            'reconciled_on' => ['required', 'date'],
            'statement_balance' => ['nullable', 'numeric'],
        ]);

        $bookBalance = (int) BankTransaction::where('bank_account_id', $bankAccount->id)
            ->selectRaw('COALESCE(SUM(debit_poisha),0) - COALESCE(SUM(credit_poisha),0) as bal')->value('bal');

        $recon = BankReconciliation::create([
            'bank_account_id' => $bankAccount->id,
            'reconciled_on' => $data['reconciled_on'],
            'statement_balance_poisha' => isset($data['statement_balance']) ? Money::toPoisha($data['statement_balance']) : null,
            'book_balance_poisha' => $bookBalance,
            'status' => 'draft',
            'reconciled_by' => $request->user()->id,
        ]);

        Audit::record('bank_reconciliation.create', $recon, null, null, $bankAccount->campus_id);

        return redirect()->route('admin.registers.bank.show', $bankAccount)->with('status', 'Reconciliation recorded.');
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
}
