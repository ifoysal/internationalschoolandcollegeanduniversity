@extends('layouts.app')

@section('title', __('portal.search.title').' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <div>
            <h1 class="h4 mb-1">{{ __('portal.search.title') }}</h1>
            <p class="text-muted mb-0 small">{{ __('portal.search.subtitle') }}</p>
        </div>
    </x-slot>
</x-page-header>

<div class="card erp-card mb-4">
    <div class="card-body p-3 p-md-4">
        <form method="GET" action="{{ route('admin.search.index') }}" class="d-flex gap-2">
            <div class="input-group input-group-lg flex-grow-1" style="max-width:640px">
                <span class="input-group-text bg-transparent"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input type="text" name="q" class="form-control"
                       placeholder="{{ __('portal.search.placeholder') }}" value="{{ $q }}" autofocus
                       aria-label="{{ __('portal.search.placeholder') }}">
            </div>
            <button class="btn btn-primary btn-lg">{{ __('portal.search.button') }}</button>
        </form>

        @if ($recent !== [] && $q === '')
            <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                <span class="text-muted small"><i class="bi bi-clock-history me-1" aria-hidden="true"></i>{{ __('portal.search.recent') }}:</span>
                @foreach ($recent as $term)
                    <a class="badge text-bg-light border text-decoration-none"
                       href="{{ route('admin.search.index', ['q' => $term]) }}">{{ $term }}</a>
                @endforeach
            </div>
        @endif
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
            <div class="text-center py-5 text-muted">
                <i class="bi bi-search display-4 d-block mb-2" aria-hidden="true"></i>
                <p class="mb-0">{{ __('portal.search.no_results', ['q' => $q]) }}</p>
            </div>
        @endif

        @if (isset($results['students']) && $results['students']->isNotEmpty())
            <div class="card erp-card mb-3">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-mortarboard me-2" aria-hidden="true"></i>{{ __('portal.search.students') }}</span>
                    <span class="badge rounded-pill text-bg-secondary">{{ $results['students']->count() }}</span>
                </div>
                <ul class="list-group list-group-flush">
                    @foreach($results['students'] as $s)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>
                                <a href="{{ route('admin.students.show', $s) }}" class="fw-semibold text-decoration-none">{{ $s->profile?->name_en ?? $s->student_no }}</a>
                                <span class="text-muted small">{{ $s->student_no }}@if($s->profile?->name_bn) · {{ $s->profile->name_bn }}@endif</span>
                            </span>
                            <span class="badge bg-light text-dark border">{{ $s->status }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (isset($results['users']) && $results['users']->isNotEmpty())
            <div class="card erp-card mb-3">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-person me-2" aria-hidden="true"></i>{{ __('portal.search.users') }}</span>
                    <span class="badge rounded-pill text-bg-secondary">{{ $results['users']->count() }}</span>
                </div>
                <ul class="list-group list-group-flush">
                    @foreach($results['users'] as $u)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>
                                <a href="{{ route('admin.users.show', $u) }}" class="fw-semibold text-decoration-none">{{ $u->profile?->full_name_en ?? $u->email ?? $u->phone }}</a>
                                <span class="text-muted small">{{ $u->email ?? $u->phone }}</span>
                            </span>
                            <span class="badge bg-light text-dark border">{{ $u->status }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (isset($results['employees']) && $results['employees']->isNotEmpty())
            <div class="card erp-card mb-3">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-person-badge me-2" aria-hidden="true"></i>{{ __('portal.search.employees') }}</span>
                    <span class="badge rounded-pill text-bg-secondary">{{ $results['employees']->count() }}</span>
                </div>
                <ul class="list-group list-group-flush">
                    @foreach($results['employees'] as $e)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>
                                <a href="{{ route('admin.employees.show', $e) }}" class="fw-semibold text-decoration-none">
                                    {{ $e->user?->profile?->full_name_en ?? $e->user?->email ?? $e->employee_no }}
                                </a>
                                <span class="text-muted small">
                                    {{ $e->employee_no }}
                                    @if ($e->designation) · {{ app()->getLocale() === 'bn' && $e->designation->name_bn ? $e->designation->name_bn : $e->designation->name_en }}@endif
                                </span>
                            </span>
                            <span class="badge bg-light text-dark border">{{ $e->status }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (isset($results['invoices']) && $results['invoices']->isNotEmpty())
            <div class="card erp-card mb-3">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-receipt me-2" aria-hidden="true"></i>{{ __('portal.search.invoices') }}</span>
                    <span class="badge rounded-pill text-bg-secondary">{{ $results['invoices']->count() }}</span>
                </div>
                <ul class="list-group list-group-flush">
                    @foreach($results['invoices'] as $inv)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>
                                <a href="{{ route('admin.invoices.show', $inv) }}" class="fw-semibold text-decoration-none">{{ $inv->invoice_no }}</a>
                                <span class="text-muted small">{{ __('portal.search.balance') }}: {{ \App\Support\Money::format($inv->balance_poisha) }}</span>
                            </span>
                            <span class="badge bg-light text-dark border">{{ $inv->status }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (isset($results['campuses']) && $results['campuses']->isNotEmpty())
            <div class="card erp-card mb-3">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-building me-2" aria-hidden="true"></i>{{ __('portal.search.campuses') }}</span>
                    <span class="badge rounded-pill text-bg-secondary">{{ $results['campuses']->count() }}</span>
                </div>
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
