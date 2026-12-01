@extends('layouts.app')

@section('title', 'Invoices — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Invoices</h1>
    </x-slot>
    @if(auth()->user()->hasPermission('invoices.manage'))
        <a href="{{ route('admin.invoices.create') }}" class="btn btn-primary">New invoice</a>
    @endif
</x-page-header>

<div class="card erp-card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label mb-1">Status</label>
                <select class="form-select" name="status">
                    <option value="">All</option>
                    @foreach (['draft', 'issued', 'partial', 'paid', 'cancelled', 'void'] as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Invoice</th><th>Student</th><th>Campus</th><th>Issue</th><th>Due</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($invoices as $inv)
                    <tr>
                        <td><code>{{ $inv->invoice_no }}</code></td>
                        <td>{{ $inv->student?->profile?->name_en ?? '—' }}</td>
                        <td>{{ $inv->campus?->name_en }}</td>
                        <td>{{ $inv->issue_date?->toDateString() ?? '—' }}</td>
                        <td>{{ $inv->due_date?->toDateString() ?? '—' }}</td>
                        <td>{{ \App\Support\Money::format($inv->total_poisha) }}</td>
                        <td>{{ \App\Support\Money::format($inv->paid_poisha) }}</td>
                        <td class="fw-semibold">{{ \App\Support\Money::format($inv->balance_poisha) }}</td>
                        <td><span class="badge {{ ['draft' => 'bg-secondary', 'issued' => 'bg-primary', 'partial' => 'bg-warning text-dark', 'paid' => 'bg-success', 'cancelled' => 'bg-dark', 'void' => 'bg-danger'][$inv->status] ?? 'bg-secondary' }}">{{ ucfirst($inv->status) }}</span></td>
                        <td class="text-end"><a href="{{ route('admin.invoices.show', $inv) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                    </tr>
                @empty
                    <x-table-empty :colspan="10">
                        No invoices found.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($invoices->hasPages())
        <div class="card-body border-top">{{ $invoices->links() }}</div>
    @endif
</div>
@endsection
