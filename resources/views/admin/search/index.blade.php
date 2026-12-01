@extends('layouts.app')

@section('title', __('portal.search.title').' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">{{ __('portal.search.title') }}</h1>
    </x-slot>
</x-page-header>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="q" class="form-control" style="max-width:480px" placeholder="{{ __('portal.search.placeholder') }}" value="{{ $q }}" autofocus>
            <button class="btn btn-primary">{{ __('portal.search.button') }}</button>
        </form>
    </div>
</div>

@if ($q !== '')
    @if (! $hasAny)
        <div class="alert alert-info">{{ __('portal.search.no_permission') }}</div>
    @elseif (mb_strlen($q) < 2)
        <div class="alert alert-info">{{ __('portal.search.too_short') }}</div>
    @else
        @php $anyResults = collect($results)->contains(fn ($r) => $r->isNotEmpty()); @endphp
        @if (! $anyResults)
            <div class="alert alert-secondary">{{ __('portal.search.no_results', ['q' => $q]) }}</div>
        @endif

        @if (isset($results['students']) && $results['students']->isNotEmpty())
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-transparent fw-semibold">{{ __('portal.search.students') }}</div>
                <ul class="list-group list-group-flush">
                    @foreach($results['students'] as $s)
                        <li class="list-group-item d-flex justify-content-between">
                            <span>
                                <a href="{{ route('admin.students.show', $s) }}" class="fw-semibold text-decoration-none">{{ $s->profile?->name_en ?? $s->student_no }}</a>
                                <span class="text-muted small">{{ $s->student_no }}@if($s->profile?->name_bn) · {{ $s->profile->name_bn }}@endif</span>
                            </span>
                            <span class="badge bg-light text-dark border align-self-center">{{ $s->status }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (isset($results['users']) && $results['users']->isNotEmpty())
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-transparent fw-semibold">{{ __('portal.search.users') }}</div>
                <ul class="list-group list-group-flush">
                    @foreach($results['users'] as $u)
                        <li class="list-group-item d-flex justify-content-between">
                            <span>
                                <a href="{{ route('admin.users.show', $u) }}" class="fw-semibold text-decoration-none">{{ $u->profile?->full_name_en ?? $u->email ?? $u->phone }}</a>
                                <span class="text-muted small">{{ $u->email ?? $u->phone }}</span>
                            </span>
                            <span class="badge bg-light text-dark border align-self-center">{{ $u->status }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (isset($results['invoices']) && $results['invoices']->isNotEmpty())
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-transparent fw-semibold">{{ __('portal.search.invoices') }}</div>
                <ul class="list-group list-group-flush">
                    @foreach($results['invoices'] as $inv)
                        <li class="list-group-item d-flex justify-content-between">
                            <span>
                                <a href="{{ route('admin.invoices.show', $inv) }}" class="fw-semibold text-decoration-none">{{ $inv->invoice_no }}</a>
                                <span class="text-muted small">{{ __('portal.search.balance') }}: {{ \App\Support\Money::format($inv->balance_poisha) }}</span>
                            </span>
                            <span class="badge bg-light text-dark border align-self-center">{{ $inv->status }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (isset($results['campuses']) && $results['campuses']->isNotEmpty())
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-transparent fw-semibold">{{ __('portal.search.campuses') }}</div>
                <ul class="list-group list-group-flush">
                    @foreach($results['campuses'] as $c)
                        <li class="list-group-item">
                            <a href="{{ route('admin.campuses.show', $c) }}" class="fw-semibold text-decoration-none">{{ $c->name_en }}</a>
                            <span class="text-muted small">{{ $c->code }}@if($c->name_bn) · {{ $c->name_bn }}@endif</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endif
@endif
@endsection
