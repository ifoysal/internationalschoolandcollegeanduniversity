@extends('layouts.app')

@section('title', 'Cashbook — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Cashbook &amp; bankbook</h1>
    </x-slot>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.journals.index') }}" class="btn btn-outline-secondary btn-sm">Journals</a>
        <a href="{{ route('admin.reports.trial-balance') }}" class="btn btn-outline-secondary btn-sm">Trial balance</a>
        <a href="{{ route('admin.reports.ledger') }}" class="btn btn-outline-secondary btn-sm">Ledger</a>
    </div>
</x-page-header>

<div class="card erp-card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-2"><input type="date" name="from" class="form-control" value="{{ request('from') }}"></div>
            <div class="col-md-2"><input type="date" name="to" class="form-control" value="{{ request('to') }}"></div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr><th>Date</th><th>Entry</th><th>Account</th><th>Description</th><th class="text-end">In</th><th class="text-end">Out</th><th class="text-end">Balance</th></tr>
            </thead>
            <tbody>
                @forelse ($rows as $l)
                    <tr>
                        <td>{{ $l->posted_on }}</td>
                        <td><code>{{ $l->entry_no }}</code></td>
                        <td><code>{{ $l->account_code }}</code> {{ $l->account_name }}</td>
                        <td>{{ $l->entry_memo ?? $l->memo ?? '—' }}</td>
                        <td class="text-end text-success">{{ $l->debit_poisha > 0 ? \App\Support\Money::format($l->debit_poisha) : '—' }}</td>
                        <td class="text-end text-danger">{{ $l->credit_poisha > 0 ? \App\Support\Money::format($l->credit_poisha) : '—' }}</td>
                        <td class="text-end fw-semibold">{{ \App\Support\Money::format($l->running_balance) }}</td>
                    </tr>
                @empty
                    <x-table-empty :colspan="7">
                        No cash/bank transactions.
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
