@extends('layouts.app')

@section('title', __('portal.parent.fees_title').' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ __('portal.parent.fees_title') }}</h1>
        <p class="text-muted mb-0">{{ __('portal.parent.fees_subtitle') }}</p>
    </div>
</div>

@if ($data['invoices']->isEmpty() && $data['payments']->isEmpty())
    <div class="card erp-card">
        <div class="card-body text-center py-5">
            <p class="text-muted mb-0">{{ __('portal.parent.no_fees') }}</p>
        </div>
    </div>
@else
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card erp-card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('portal.parent.total_billed') }}</div>
                    <div class="fs-4 fw-semibold">{{ \App\Support\Money::format($data['totals']['billed']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card erp-card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('portal.self.paid') }}</div>
                    <div class="fs-4 fw-semibold text-success">{{ \App\Support\Money::format($data['totals']['paid']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card erp-card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('portal.self.balance') }}</div>
                    <div class="fs-4 fw-semibold {{ $data['totals']['balance'] > 0 ? 'text-danger' : '' }}">{{ \App\Support\Money::format($data['totals']['balance']) }}</div>
                </div>
            </div>
        </div>
    </div>

    @if ($data['invoices']->isNotEmpty())
        <div class="card erp-card mb-4">
            <div class="card-header bg-transparent fw-semibold">{{ __('portal.self.fees') }}</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('portal.parent.child') }}</th>
                            <th>{{ __('portal.self.invoice') }}</th>
                            <th>{{ __('portal.self.issue_date') }}</th>
                            <th>{{ __('portal.self.due_date') }}</th>
                            <th>{{ __('portal.self.total') }}</th>
                            <th>{{ __('portal.self.paid') }}</th>
                            <th>{{ __('portal.self.balance') }}</th>
                            <th>{{ __('portal.self.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['invoices'] as $invoice)
                            <tr>
                                <td>{{ $invoice->student?->profile?->name_en ?? $invoice->student?->student_no ?? '—' }}</td>
                                <td>
                                    {{ $invoice->invoice_no }}
                                    <div class="text-muted small">
                                        @foreach ($invoice->items->take(2) as $item)
                                            {{ $item->description }}@if (! $loop->last), @endif
                                        @endforeach
                                        @if ($invoice->items->count() > 2)…@endif
                                    </div>
                                </td>
                                <td>{{ $invoice->issue_date ?? '—' }}</td>
                                <td>{{ $invoice->due_date ?? '—' }}</td>
                                <td>{{ \App\Support\Money::format($invoice->total_poisha) }}</td>
                                <td>{{ \App\Support\Money::format($invoice->paid_poisha) }}</td>
                                <td>{{ \App\Support\Money::format($invoice->balance_poisha) }}</td>
                                <td>
                                    <span class="badge bg-{{ $invoice->status === 'paid' ? 'success' : ($invoice->status === 'partial' ? 'warning text-dark' : 'info text-dark') }}">{{ $invoice->status }}</span>
                                    @if (in_array($invoice->status, ['issued', 'partial']) && $invoice->balance_poisha > 0)
                                        <div class="mt-1">
                                            <a href="{{ route('payments.checkout', $invoice) }}" class="btn btn-sm btn-outline-success py-0">{{ __('portal.payments.pay_now') }}</a>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($data['payments']->isNotEmpty())
        <div class="card erp-card">
            <div class="card-header bg-transparent fw-semibold">{{ __('portal.self.payments') }}</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('portal.parent.child') }}</th>
                            <th>{{ __('portal.self.invoice') }}</th>
                            <th>{{ __('portal.parent.receipt') }}</th>
                            <th>{{ __('portal.self.paid_on') }}</th>
                            <th class="text-end">{{ __('portal.self.total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['payments'] as $allocation)
                            <tr>
                                <td>{{ $allocation->invoice?->student?->profile?->name_en ?? $allocation->invoice?->student?->student_no ?? '—' }}</td>
                                <td>{{ $allocation->invoice?->invoice_no ?? '—' }}</td>
                                <td>
                                    {{ $allocation->payment?->receipt_no ?? '—' }}
                                    <span class="text-muted">· {{ $allocation->payment?->method?->name_en ?? '—' }}</span>
                                </td>
                                <td>{{ $allocation->payment?->received_at?->format('d M Y') ?? $allocation->created_at?->format('d M Y') ?? '—' }}</td>
                                <td class="text-end">{{ \App\Support\Money::format($allocation->amount_poisha) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endif
@endsection
