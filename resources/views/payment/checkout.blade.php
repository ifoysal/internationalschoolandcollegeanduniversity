@extends('layouts.app')

@section('title', __('portal.payments.checkout_title').' — '.config('app.name'))

@section('content')
<div class="container" style="max-width:560px">
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body p-4">
            <h1 class="h5 mb-1">{{ __('portal.payments.checkout_title') }}</h1>
            <p class="text-muted small mb-4">
                {{ __('portal.payments.invoice') }} {{ $invoice->invoice_no }} ·
                {{ __('portal.payments.amount') }}: <strong>৳{{ number_format($invoice->balance_poisha / 100, 2) }}</strong>
            </p>

            @if (session('error'))
                <div class="alert alert-danger py-2">{{ session('error') }}</div>
            @endif

            @if ($gateways->isEmpty())
                <div class="alert alert-warning py-2">{{ __('portal.payments.no_gateways') }}</div>
            @else
                <form method="POST" action="{{ route('payments.checkout.store', $invoice) }}">
                    @csrf
                    <div class="list-group mb-3">
                        @foreach ($gateways as $gw)
                            <label class="list-group-item d-flex align-items-center gap-2">
                                <input type="radio" name="gateway" value="{{ $gw['key'] }}" class="form-check-input mt-0" required>
                                <span class="fw-semibold">{{ $gw['label'] }}</span>
                                <span class="badge bg-light text-dark border ms-auto">{{ $gw['key'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    <button class="btn btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                        {{ __('portal.payments.pay_now') }}
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
