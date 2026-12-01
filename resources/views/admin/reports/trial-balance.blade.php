@extends('layouts.app')

@section('title', 'Trial balance — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Trial balance</h1>
    </x-slot>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.journals.index') }}" class="btn btn-outline-secondary btn-sm">Journals</a>
        <a href="{{ route('admin.reports.ledger') }}" class="btn btn-outline-secondary btn-sm">Ledger</a>
        <a href="{{ route('admin.reports.cashbook') }}" class="btn btn-outline-secondary btn-sm">Cashbook</a>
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
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Code</th><th>Account</th><th>Type</th><th class="text-end">Debit</th><th class="text-end">Credit</th><th class="text-end">Balance</th></tr>
            </thead>
            <tbody>
                @php $totD = 0; $totC = 0; @endphp
                @forelse ($rows as $r)
                    @php
                        $d = (int) $r->total_debit; $c = (int) $r->total_credit;
                        $totD += $d; $totC += $c;
                        $bal = in_array($r->type, ['asset', 'expense'], true) ? $d - $c : $c - $d;
                    @endphp
                    <tr>
                        <td><code>{{ $r->code }}</code></td>
                        <td>{{ $r->name_en }}</td>
                        <td><span class="badge bg-secondary">{{ $r->type }}</span></td>
                        <td class="text-end">{{ $d ? \App\Support\Money::format($d) : '—' }}</td>
                        <td class="text-end">{{ $c ? \App\Support\Money::format($c) : '—' }}</td>
                        <td class="text-end fw-semibold">{{ \App\Support\Money::format($bal) }}</td>
                    </tr>
                @empty
                    <x-table-empty :colspan="6">
                        No posted entries in range.
                    </x-table-empty>
                @endforelse
            </tbody>
            @if ($rows->isNotEmpty())
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end">Totals</th>
                        <th class="text-end">{{ \App\Support\Money::format($totD) }}</th>
                        <th class="text-end">{{ \App\Support\Money::format($totC) }}</th>
                        <th class="text-end {{ $totD === $totC ? 'text-success' : 'text-danger' }}">{{ $totD === $totC ? 'Balanced' : 'Out of balance' }}</th>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
