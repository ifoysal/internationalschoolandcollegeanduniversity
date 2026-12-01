@extends('layouts.app')

@section('title', 'Invoice '.$invoice->invoice_no.' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <div>
            <h1 class="h4 mb-0">Invoice <code>{{ $invoice->invoice_no }}</code></h1>
            <div class="text-muted small">
                {{ $invoice->student?->profile?->name_en }} · {{ $invoice->campus?->name_en }}
                · <span class="badge {{ ['draft' => 'bg-secondary', 'issued' => 'bg-primary', 'partial' => 'bg-warning text-dark', 'paid' => 'bg-success', 'cancelled' => 'bg-dark'][$invoice->status] ?? 'bg-secondary' }}">{{ ucfirst($invoice->status) }}</span>
            </div>
        </div>
    </x-slot>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.invoices.pdf', $invoice) }}" target="_blank" class="btn btn-outline-secondary">PDF</a>
        <a href="{{ route('admin.invoices.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>
</x-page-header>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card erp-card mb-3">
            <div class="card-header"><h2 class="h6 mb-0">Items</h2></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Description</th><th>Fee type</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        @foreach ($invoice->items as $item)
                            <tr>
                                <td>{{ $item->description }}</td>
                                <td>{{ $item->feeType?->code ?? '—' }}</td>
                                <td class="text-end">{{ \App\Support\Money::format($item->total_poisha) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><th colspan="2" class="text-end">Total</th><th class="text-end">{{ \App\Support\Money::format($invoice->total_poisha) }}</th></tr>
                        <tr><th colspan="2" class="text-end">Paid</th><th class="text-end">{{ \App\Support\Money::format($invoice->paid_poisha) }}</th></tr>
                        <tr><th colspan="2" class="text-end">Balance</th><th class="text-end fw-bold">{{ \App\Support\Money::format($invoice->balance_poisha) }}</th></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Payments applied</h2></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        @forelse ($invoice->allocations as $alloc)
                            <tr>
                                <td><code>{{ $alloc->payment?->receipt_no }}</code></td>
                                <td>{{ $alloc->payment?->received_at?->format('Y-m-d') }}</td>
                                <td>{{ $alloc->payment?->method?->name_en }}</td>
                                <td class="text-end">{{ \App\Support\Money::format($alloc->amount_poisha) }}</td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="4">
                                No payments yet.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card erp-card">
            <div class="card-body">
                <dl class="row mb-3">
                    <dt class="col-5">Billing name</dt><dd class="col-7">{{ $invoice->billing_name_snapshot ?? '—' }}</dd>
                    <dt class="col-5">Issue date</dt><dd class="col-7">{{ $invoice->issue_date?->toDateString() ?? '—' }}</dd>
                    <dt class="col-5">Due date</dt><dd class="col-7">{{ $invoice->due_date?->toDateString() ?? '—' }}</dd>
                </dl>
                @if($canManage)
                    <div class="d-flex gap-2">
                        @if($invoice->status === 'draft')
                            <form method="POST" action="{{ route('admin.invoices.issue', $invoice) }}" onsubmit="return confirm('Issue this invoice? A journal entry will be posted.')">
                                @csrf
                                <button class="btn btn-primary">Issue invoice</button>
                            </form>
                        @endif
                        @if(in_array($invoice->status, ['draft', 'issued']) && $invoice->paid_poisha == 0)
                            <form method="POST" action="{{ route('admin.invoices.cancel', $invoice) }}" onsubmit="return confirm('Cancel this invoice?')">
                                @csrf
                                <button class="btn btn-outline-danger">Cancel</button>
                            </form>
                        @endif
                        @if(in_array($invoice->status, ['issued', 'partial']) && $invoice->due_date && now()->gt($invoice->due_date))
                            <form method="POST" action="{{ route('admin.invoices.late-fee', $invoice) }}" class="d-flex gap-1">
                                @csrf
                                <input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" placeholder="৳ (blank = auto)" style="width:130px">
                                <button class="btn btn-sm btn-outline-warning" title="Leave blank to use the configured late fee %">Add late fee</button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
