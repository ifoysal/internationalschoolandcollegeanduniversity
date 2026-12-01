@extends('layouts.app')

@section('title', __('portal.payments.title').' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">{{ __('portal.payments.title') }}</h1>
    </x-slot>
</x-page-header>

@if (session('success'))
    <div class="alert alert-success py-2">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger py-2">{{ session('error') }}</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-3">
            <div class="small text-muted">{{ __('portal.payments.recon_paid') }}</div>
            <div class="h5 mb-0">{{ $recon['paid_count'] }} <small class="text-muted">{{ \App\Support\Money::format($recon['paid_poisha'], 0) }}</small></div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-3">
            <div class="small text-muted">{{ __('portal.payments.recon_unsettled') }}</div>
            <div class="h5 mb-0 {{ $recon['unsettled']->isNotEmpty() ? 'text-danger' : 'text-success' }}">{{ $recon['unsettled']->count() }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-3">
            <div class="small text-muted">{{ __('portal.payments.recon_pending') }}</div>
            <div class="h5 mb-0">{{ $recon['pending'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-3">
            <div class="small text-muted">{{ __('portal.payments.recon_failed_7d') }}</div>
            <div class="h5 mb-0 {{ $recon['failed_7d'] > 0 ? 'text-warning' : '' }}">{{ $recon['failed_7d'] }}</div>
        </div></div>
    </div>
</div>

@if ($recon['unsettled']->isNotEmpty())
    <div class="alert alert-danger py-2">
        <strong>{{ __('portal.payments.recon_warning') }}</strong>
        <ul class="mb-0 small">
            @foreach ($recon['unsettled'] as $u)
                <li>{{ \Illuminate\Support\Str::limit($u->id, 12) }} · {{ $u->gateway }} · {{ \App\Support\Money::format($u->amount_poisha) }} · {{ $u->paid_at?->diffForHumans() }}</li>
            @endforeach
        </ul>
    </div>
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
                            @if($gw['inst_override'])
                                <span class="badge bg-info text-dark">{{ __('portal.payments.inst_override') }}</span>
                            @endif
                        </span>
                        <form method="POST" action="{{ route('admin.payment-gateways.toggle', $gw['key']) }}">
                            @csrf
                            <button class="btn btn-sm {{ $gw['active'] ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                {{ $gw['active'] ? __('portal.payments.disable') : __('portal.payments.enable') }}
                            </button>
                        </form>
                    </div>
                    @if(!empty($gw['cred_fields']))
                        <button class="btn btn-sm btn-link px-0 mt-2" data-bs-toggle="collapse" data-bs-target="#cred-{{ $gw['key'] }}">
                            {{ __('portal.payments.credentials') }}
                        </button>
                        <div class="collapse" id="cred-{{ $gw['key'] }}">
                            <form method="POST" action="{{ route('admin.payment-gateways.credentials', $gw['key']) }}" class="border rounded p-2 mt-1">
                                @csrf
                                <div class="small text-muted mb-2">{{ __('portal.payments.credentials_hint') }}</div>
                                @foreach($gw['cred_fields'] as $field)
                                    <div class="mb-1">
                                        <label class="form-label small mb-0 text-muted">{{ strtoupper($field) }}</label>
                                        <input type="password" name="cred[{{ $field }}]" class="form-control form-control-sm" autocomplete="off" placeholder="{{ __('portal.payments.leave_blank') }}">
                                    </div>
                                @endforeach
                                <button class="btn btn-sm btn-primary mt-1">{{ __('portal.payments.save_credentials') }}</button>
                            </form>
                        </div>
                    @endif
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
                        <td>{{ \App\Support\Money::format($t->amount_poisha) }}</td>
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
                    <x-table-empty :colspan="7">
                        {{ __('portal.payments.no_transactions') }}
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($transactions->hasPages())
        <div class="card-footer bg-transparent">{{ $transactions->links() }}</div>
    @endif
</div>

<div class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-transparent fw-semibold">{{ __('portal.payments.recent_callbacks') }}</div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>{{ __('portal.payments.col_gateway') }}</th>
                    <th>{{ __('portal.payments.col_event') }}</th>
                    <th>{{ __('portal.payments.col_signature') }}</th>
                    <th>{{ __('portal.payments.col_processed') }}</th>
                    <th>{{ __('portal.payments.col_received') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($callbacks as $cb)
                    <tr>
                        <td>{{ $cb->gateway }}</td>
                        <td class="small font-monospace">{{ \Illuminate\Support\Str::limit((string) $cb->event_id, 24) }}</td>
                        <td><span class="badge bg-{{ $cb->signature_ok ? 'success' : 'danger' }}">{{ $cb->signature_ok ? 'ok' : 'bad' }}</span></td>
                        <td><span class="badge bg-{{ $cb->processed ? 'success' : 'warning text-dark' }}">{{ $cb->processed ? 'yes' : 'no' }}</span>
                            @if($cb->error)<div class="small text-danger">{{ \Illuminate\Support\Str::limit($cb->error, 60) }}</div>@endif</td>
                        <td class="small">{{ $cb->received_at?->format('d M H:i') }}</td>
                    </tr>
                @empty
                    <x-table-empty :colspan="5">
                        {{ __('portal.payments.no_callbacks') }}
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
