@extends('layouts.app')

@section('title', __('portal.payments.title').' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">{{ __('portal.payments.title') }}</h1>
</div>

@if (session('success'))
    <div class="alert alert-success py-2">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger py-2">{{ session('error') }}</div>
@endif

<div class="row g-3 mb-4">
    @foreach($gateways as $gw)
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-semibold">{{ $gw['label'] }}</div>
                            <div class="small text-muted">{{ $gw['key'] }}</div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-{{ $gw['mode'] === 'production' ? 'success' : 'warning text-dark' }}">{{ strtoupper($gw['mode']) }}</span>
                            <div class="small mt-1">
                                @if($gw['configured'])
                                    <span class="text-success">{{ __('portal.payments.configured') }}</span>
                                @else
                                    <span class="text-danger">{{ __('portal.payments.not_configured') }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 d-flex justify-content-between align-items-center">
                        <span class="small">
                            @if($gw['active'])
                                <span class="badge bg-success">{{ __('portal.payments.enabled') }}</span>
                            @else
                                <span class="badge bg-secondary">{{ __('portal.payments.disabled') }}</span>
                            @endif
                        </span>
                        <form method="POST" action="{{ route('admin.payment-gateways.toggle', $gw['key']) }}">
                            @csrf
                            <button class="btn btn-sm {{ $gw['active'] ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                {{ $gw['active'] ? __('portal.payments.disable') : __('portal.payments.enable') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent fw-semibold">{{ __('portal.payments.transactions') }}</div>
    <div class="card-body p-0">
        <form method="GET" class="d-flex gap-2 p-3 border-bottom">
            <select name="gateway" class="form-select form-select-sm" style="max-width:180px">
                <option value="">{{ __('portal.payments.all_gateways') }}</option>
                @foreach($gateways as $gw)<option value="{{ $gw['key'] }}" @selected(request('gateway')===$gw['key'])>{{ $gw['label'] }}</option>@endforeach
            </select>
            <select name="status" class="form-select form-select-sm" style="max-width:180px">
                <option value="">{{ __('portal.payments.all_statuses') }}</option>
                @foreach(['initiated','pending','paid','failed','cancelled','expired','refunded'] as $s)
                    <option value="{{ $s }}" @selected(request('status')===$s)>{{ $s }}</option>
                @endforeach
            </select>
            <button class="btn btn-sm btn-outline-secondary">Filter</button>
        </form>
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>{{ __('portal.payments.col_txn') }}</th>
                    <th>{{ __('portal.payments.col_gateway') }}</th>
                    <th>{{ __('portal.payments.col_amount') }}</th>
                    <th>{{ __('portal.payments.col_status') }}</th>
                    <th>{{ __('portal.payments.col_payable') }}</th>
                    <th>{{ __('portal.payments.col_date') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $t)
                    <tr>
                        <td class="small font-monospace">{{ \Illuminate\Support\Str::limit($t->id, 12) }}</td>
                        <td>{{ $t->gateway }}</td>
                        <td>৳{{ number_format($t->amount_poisha / 100, 2) }}</td>
                        <td><span class="badge bg-{{ ['paid'=>'success','failed'=>'danger','cancelled'=>'secondary','expired'=>'secondary','refunded'=>'info','pending'=>'warning text-dark','initiated'=>'primary'][$t->status] ?? 'secondary' }}">{{ $t->status }}</span></td>
                        <td class="small">{{ $t->payable_type ? class_basename($t->payable_type).' #'.\Illuminate\Support\Str::limit((string)$t->payable_id, 8) : '—' }}</td>
                        <td class="small">{{ $t->created_at->format('d M Y H:i') }}</td>
                        <td class="text-end text-nowrap">
                            @if(in_array($t->status, ['initiated','pending']))
                                <form method="POST" action="{{ route('admin.payment-transactions.verify', $t->id) }}" class="d-inline">@csrf
                                    <button class="btn btn-sm btn-outline-primary">{{ __('portal.payments.verify_now') }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.payment-transactions.cancel', $t->id) }}" class="d-inline" onsubmit="return confirm('{{ __('portal.payments.cancel_confirm') }}')">@csrf
                                    <button class="btn btn-sm btn-outline-secondary">{{ __('portal.payments.cancel') }}</button>
                                </form>
                            @endif
                            @if($t->status === 'paid')
                                <button class="btn btn-sm btn-outline-warning" data-bs-toggle="collapse" data-bs-target="#refund-{{ $t->id }}">{{ __('portal.payments.refund') }}</button>
                            @endif
                        </td>
                    </tr>
                    @if($t->status === 'paid')
                        <tr class="collapse" id="refund-{{ $t->id }}">
                            <td colspan="7" class="bg-light">
                                <form method="POST" action="{{ route('admin.payment-transactions.refund', $t->id) }}" class="d-flex gap-2 align-items-end">
                                    @csrf
                                    <div><label class="small">{{ __('portal.payments.refund_amount') }}</label>
                                        <input type="number" step="0.01" min="0.01" max="{{ $t->amount_poisha/100 }}" name="amount" class="form-control form-control-sm" style="width:140px" required></div>
                                    <div class="flex-grow-1"><label class="small">{{ __('portal.payments.refund_reason') }}</label>
                                        <input type="text" name="reason" class="form-control form-control-sm"></div>
                                    <button class="btn btn-sm btn-warning">{{ __('portal.payments.refund_submit') }}</button>
                                </form>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">{{ __('portal.payments.no_transactions') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($transactions->hasPages())
        <div class="card-footer bg-transparent">{{ $transactions->links() }}</div>
    @endif
</div>
@endsection
