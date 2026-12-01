@extends('layouts.app')

@section('title', __('portal.payments.result_title').' — '.config('app.name'))

@section('content')
<div class="container" style="max-width:640px">
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body text-center py-5">
            @php($state = $transaction?->status ?? $state)
            @if($state === 'paid')
                <div class="display-4 text-success mb-3">&#10003;</div>
                <h1 class="h4">{{ __('portal.payments.paid_title') }}</h1>
                <p class="text-muted">{{ __('portal.payments.paid_text') }}</p>
            @elseif($state === 'failed')
                <div class="display-4 text-danger mb-3">&#10007;</div>
                <h1 class="h4">{{ __('portal.payments.failed_title') }}</h1>
                <p class="text-muted">{{ __('portal.payments.failed_text') }}</p>
            @elseif($state === 'cancelled')
                <h1 class="h4">{{ __('portal.payments.cancelled_title') }}</h1>
                <p class="text-muted">{{ __('portal.payments.cancelled_text') }}</p>
            @elseif($state === 'invalid')
                <h1 class="h4 text-danger">{{ __('portal.payments.invalid_title') }}</h1>
                <p class="text-muted">{{ __('portal.payments.invalid_text') }}</p>
            @else
                <h1 class="h4">{{ __('portal.payments.pending_title') }}</h1>
                <p class="text-muted">{{ __('portal.payments.pending_text') }}</p>
            @endif

            @if($transaction)
                <div class="small text-muted mt-3">
                    {{ __('portal.payments.txn_ref') }}: <code>{{ $transaction->id }}</code><br>
                    {{ __('portal.payments.amount') }}: {{ \App\Support\Money::format($transaction->amount_poisha) }}
                    · {{ $transaction->gateway }}
                </div>
            @endif

            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : '/' }}" class="btn btn-outline-secondary mt-4">Back</a>
        </div>
    </div>
</div>
@endsection
