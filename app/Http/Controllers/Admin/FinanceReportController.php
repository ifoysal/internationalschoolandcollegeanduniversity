<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\ChartOfAccount;
use App\Models\JournalLine;
use App\Services\CampusScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinanceReportController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function trialBalance(Request $request): View
    {
        $user = $request->user();
        $campusIds = $this->scope->applyTo(Campus::query(), $user, $user->institution_id)->pluck('id');

        $rows = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.entry_id')
            ->join('chart_of_accounts', 'chart_of_accounts.id', '=', 'journal_lines.account_id')
            ->where('journal_entries.institution_id', $user->institution_id)
            ->where('journal_entries.status', 'posted')
            ->when($campusIds->isNotEmpty(), fn ($q) => $q->whereIn('journal_lines.campus_id', $campusIds))
            ->when($request->from, fn ($q, $v) => $q->where('journal_entries.posted_on', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->where('journal_entries.posted_on', '<=', $v))
            ->groupBy('chart_of_accounts.id', 'chart_of_accounts.code', 'chart_of_accounts.name_en', 'chart_of_accounts.type')
            ->select(
                'chart_of_accounts.id', 'chart_of_accounts.code', 'chart_of_accounts.name_en', 'chart_of_accounts.type',
                DB::raw('SUM(journal_lines.debit_poisha) as total_debit'),
                DB::raw('SUM(journal_lines.credit_poisha) as total_credit'),
            )
            ->orderBy('chart_of_accounts.code')
            ->get();

        return view('admin.reports.trial-balance', ['rows' => $rows]);
    }

    public function ledger(Request $request): View
    {
        $user = $request->user();
        $account = ChartOfAccount::where('institution_id', $user->institution_id)
            ->where('code', $request->account ?? '')->firstOrFail();

        $campusIds = $this->scope->applyTo(Campus::query(), $user, $user->institution_id)->pluck('id');
        $debitNormal = in_array($account->type, ['asset', 'expense'], true);

        $lines = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.entry_id')
            ->where('journal_entries.institution_id', $user->institution_id)
            ->where('journal_entries.status', 'posted')
            ->where('journal_lines.account_id', $account->id)
            ->when($campusIds->isNotEmpty(), fn ($q) => $q->whereIn('journal_lines.campus_id', $campusIds))
            ->when($request->from, fn ($q, $v) => $q->where('journal_entries.posted_on', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->where('journal_entries.posted_on', '<=', $v))
            ->orderBy('journal_entries.posted_on')->orderBy('journal_entries.entry_no')
            ->select('journal_lines.*', 'journal_entries.entry_no', 'journal_entries.posted_on', 'journal_entries.memo as entry_memo')
            ->with('campus:id,name_en')
            ->get();

        $balance = 0;
        $rows = $lines->map(function ($l) use (&$balance, $debitNormal) {
            $balance += $debitNormal
                ? ((int) $l->debit_poisha - (int) $l->credit_poisha)
                : ((int) $l->credit_poisha - (int) $l->debit_poisha);
            $l->running_balance = $balance;

            return $l;
        });

        return view('admin.reports.ledger', [
            'account' => $account,
            'rows' => $rows,
            'closingBalance' => $balance,
            'accounts' => ChartOfAccount::where('institution_id', $user->institution_id)
                ->where('is_active', true)->where('is_postable', true)->orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function cashbook(Request $request): View
    {
        $user = $request->user();
        $campusIds = $this->scope->applyTo(Campus::query(), $user, $user->institution_id)->pluck('id');

        // Cashbook = journal lines hitting cash (1000*) / bank (1100*) accounts.
        $rows = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.entry_id')
            ->join('chart_of_accounts', 'chart_of_accounts.id', '=', 'journal_lines.account_id')
            ->where('journal_entries.institution_id', $user->institution_id)
            ->where('journal_entries.status', 'posted')
            ->where(fn ($q) => $q->where('chart_of_accounts.code', 'like', '1000%')->orWhere('chart_of_accounts.code', 'like', '1100%'))
            ->when($campusIds->isNotEmpty(), fn ($q) => $q->whereIn('journal_lines.campus_id', $campusIds))
            ->when($request->from, fn ($q, $v) => $q->where('journal_entries.posted_on', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->where('journal_entries.posted_on', '<=', $v))
            ->orderBy('journal_entries.posted_on')->orderBy('journal_entries.entry_no')
            ->select('journal_lines.debit_poisha', 'journal_lines.credit_poisha', 'journal_lines.memo',
                'journal_entries.entry_no', 'journal_entries.posted_on', 'journal_entries.memo as entry_memo',
                'chart_of_accounts.code as account_code', 'chart_of_accounts.name_en as account_name')
            ->get();

        $balance = 0;
        $rows = $rows->map(function ($l) use (&$balance) {
            $balance += (int) $l->debit_poisha - (int) $l->credit_poisha;
            $l->running_balance = $balance;

            return $l;
        });

        return view('admin.reports.cashbook', ['rows' => $rows, 'closingBalance' => $balance]);
    }
}
