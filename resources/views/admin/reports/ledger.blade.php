@extends('layouts.app')

@section('title', 'Ledger — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Ledger — <code>{{ $account->code }}</code> {{ $account->name_en }}</h1>
    </x-slot>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.journals.index') }}" class="btn btn-outline-secondary btn-sm">Journals</a>
        <a href="{{ route('admin.reports.trial-balance') }}" class="btn btn-outline-secondary btn-sm">Trial balance</a>
        <a href="{{ route('admin.reports.cashbook') }}" class="btn btn-outline-secondary btn-sm">Cashbook</a>
    </div>
</x-page-header>

<div class="card erp-card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label mb-1">Account</label>
                <select name="account" class="form-select" required>
                    @foreach ($accounts as $a)
                        <option value="{{ $a->code }}" @selected(request('account') === $a->code)>{{ $a->code }} — {{ $a->name_en }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input type="date" name="from" class="form-control" value="{{ request('from') }}"></div>
            <div class="col-md-2"><input type="date" name="to" class="form-control" value="{{ request('to') }}"></div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Run</button></div>
        </form>
    </div>
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr><th>Date</th><th>Entry</th><th>Description</th><th>Campus</th><th class="text-end">Debit</th><th class="text-end">Credit</th><th class="text-end">Balance</th></tr>
            </thead>
            <tbody>
                @forelse ($rows as $l)
                    <tr>
                        <td>{{ $l->posted_on }}</td>
                        <td><code>{{ $l->entry_no }}</code></td>
                        <td>{{ $l->entry_memo ?? $l->memo ?? '—' }}</td>
                        <td>{{ $l->campus?->name_en ?? '—' }}</td>
                        <td class="text-end">{{ $l->debit_poisha > 0 ? \App\Support\Money::format($l->debit_poisha) : '—' }}</td>
                        <td class="text-end">{{ $l->credit_poisha > 0 ? \App\Support\Money::format($l->credit_poisha) : '—' }}</td>
                        <td class="text-end fw-semibold">{{ \App\Support\Money::format($l->running_balance) }}</td>
                    </tr>
                @empty
                    <x-table-empty :colspan="7">
                        No transactions for this account.
                    </x-table-empty>
                @endforelse
            </tbody>
            @if ($rows->isNotEmpty())
                <tfoot>
                    <tr>
                        <th colspan="6" class="text-end">Closing balance</th>
                        <th class="text-end">{{ \App\Support\Money::format($closingBalance) }}</th>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
