@extends('layouts.app')

@section('title', 'Bank register — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <div>
            <h1 class="h4 mb-0">{{ $bank->bank_name }} — {{ $bank->account_no }}</h1>
            <div class="text-muted small">{{ $bank->campus?->name_en }} · <code>{{ $bank->account?->code }}</code> {{ $bank->account?->name_en }}</div>
        </div>
    </x-slot>
    <a href="{{ route('admin.registers.index') }}" class="btn btn-outline-secondary">Back</a>
</x-page-header>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

@php $canManage = auth()->user()->hasPermission('accounts.manage'); @endphp

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card erp-card mb-3">
            <div class="card-header"><h2 class="h6 mb-0">Transactions</h2></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Date</th><th>Description</th><th class="text-end">In</th><th class="text-end">Out</th><th class="text-end">Balance</th></tr></thead>
                    <tbody>
                        @forelse ($transactions as $t)
                            <tr>
                                <td>{{ $t->txn_date->toDateString() }}</td>
                                <td>{{ $t->description ?? '—' }}</td>
                                <td class="text-end text-success">{{ $t->debit_poisha > 0 ? \App\Support\Money::format($t->debit_poisha) : '—' }}</td>
                                <td class="text-end text-danger">{{ $t->credit_poisha > 0 ? \App\Support\Money::format($t->credit_poisha) : '—' }}</td>
                                <td class="text-end fw-semibold">{{ \App\Support\Money::format($t->running_balance) }}</td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="5">
                                No transactions yet.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                    @if ($transactions->isNotEmpty())
                        <tfoot>
                            <tr><th colspan="4" class="text-end">Book balance</th><th class="text-end">{{ \App\Support\Money::format($bookBalance) }}</th></tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Reconciliations</h2></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Date</th><th>Statement</th><th>Book</th><th>Difference</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($reconciliations as $rec)
                            @php $diff = ($rec->statement_balance_poisha ?? 0) - ($rec->book_balance_poisha ?? 0); @endphp
                            <tr>
                                <td>{{ $rec->reconciled_on->toDateString() }}</td>
                                <td>{{ $rec->statement_balance_poisha !== null ? \App\Support\Money::format($rec->statement_balance_poisha) : '—' }}</td>
                                <td>{{ $rec->book_balance_poisha !== null ? \App\Support\Money::format($rec->book_balance_poisha) : '—' }}</td>
                                <td class="{{ $diff === 0 ? 'text-success' : 'text-danger' }}">{{ $rec->statement_balance_poisha !== null ? \App\Support\Money::format($diff) : '—' }}</td>
                                <td><span class="badge bg-secondary">{{ ucfirst($rec->status) }}</span></td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="5">
                                No reconciliations.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @if($canManage)
            <div class="card erp-card mb-3">
                <div class="card-header"><h2 class="h6 mb-0">Add transaction</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.registers.transactions.store', $bank) }}">
                        @csrf
                        <div class="mb-2"><input type="date" name="txn_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                        <div class="mb-2"><input type="text" name="description" class="form-control" placeholder="Description"></div>
                        <div class="row g-2 mb-3">
                            <div class="col-6"><input type="number" step="0.01" min="0" name="debit" class="form-control" placeholder="In (৳)"></div>
                            <div class="col-6"><input type="number" step="0.01" min="0" name="credit" class="form-control" placeholder="Out (৳)"></div>
                        </div>
                        <button class="btn btn-sm btn-primary">Add</button>
                    </form>
                </div>
            </div>

            <div class="card erp-card">
                <div class="card-header"><h2 class="h6 mb-0">Reconcile</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.registers.reconciliations.store', $bank) }}">
                        @csrf
                        <div class="mb-2"><input type="date" name="reconciled_on" class="form-control" value="{{ now()->toDateString() }}" required></div>
                        <div class="mb-3"><input type="number" step="0.01" name="statement_balance" class="form-control" placeholder="Statement balance (৳)"></div>
                        <button class="btn btn-sm btn-outline-primary">Record reconciliation</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
