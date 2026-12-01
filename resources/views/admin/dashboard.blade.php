@extends('layouts.app')

@section('title', __('portal.dashboard.title').' — '.config('app.name'))

@section('content')
@php($ctx = $portalContext ?? null)
<x-page-header>
    <x-slot name="heading">
        <div>
            <h1 class="h4 mb-1">{{ __('portal.dashboard.title') }}</h1>
            <p class="text-muted mb-0">
                {{ __('portal.dashboard.welcome') }}, {{ $user->profile?->full_name_en ?? $user->email ?? $user->phone }}.
                @if ($ctx['grant'] ?? null)
                    · {{ $ctx['grant']->role->name }}
                    @if (($portalCampus ?? null))
                        · {{ $portalCampus->name_en }}
                    @endif
                @endif
            </p>
        </div>
    </x-slot>
    @if (($portalGrants ?? collect())->count() > 1)
        <a href="{{ route('portal.select') }}" class="btn btn-sm btn-outline-primary">
            {{ __('portal.topbar.switch_workspace') }}
        </a>
    @endif
</x-page-header>

<div class="row g-3 mb-4">
    @foreach ($dashboard['kpis'] as $kpi)
        <div class="col-6 col-lg-3">
            <div class="card erp-card erp-stat h-100">
                <div class="card-body py-3">
                    <div class="text-muted small text-uppercase">{{ __($kpi['label']) }}</div>
                    <div class="h3 mb-0">{{ $kpi['value'] }}</div>
                    @if ($kpi['route'] && \Illuminate\Support\Facades\Route::has($kpi['route']))
                        <a href="{{ route($kpi['route']) }}" class="small">{{ __('portal.dashboard.kpi.view') ?? '' }}</a>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card erp-card mb-4">
            <div class="card-header bg-transparent fw-semibold">{{ __('portal.dashboard.activity.title') }}</div>
            <ul class="list-group list-group-flush">
                @forelse ($dashboard['activity'] as $log)
                    <li class="list-group-item d-flex justify-content-between align-items-start">
                        <div>
                            <div class="small fw-semibold">{{ $log->action }}</div>
                            <div class="small text-muted">
                                {{ class_basename($log->subject_type) }}@if ($log->subject_id) #{{ \Illuminate\Support\Str::limit($log->subject_id, 8, '') }}@endif
                                @if ($log->actor) · {{ __('portal.dashboard.activity.by') }} {{ $log->actor->name }}@endif
                            </div>
                        </div>
                        <span class="small text-muted text-nowrap">{{ $log->created_at?->diffForHumans() }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted">{{ __('portal.dashboard.activity.empty') }}</li>
                @endforelse
            </ul>
        </div>

        @if (! empty($dashboard['ops']))
            <div class="card erp-card mt-4">
                <div class="card-header bg-transparent fw-semibold">{{ __('portal.dashboard.ops.title') }}</div>
                <ul class="list-group list-group-flush">
                    @foreach ($dashboard['ops'] as $item)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>{{ __($item['label']) }}</span>
                            <span>
                                <span class="badge bg-{{ $item['tone'] }}">{{ $item['count'] }}</span>
                                @if ($item['route'] && \Illuminate\Support\Facades\Route::has($item['route']))
                                    <a href="{{ route($item['route']) }}" class="btn btn-sm btn-outline-primary ms-2">{{ __('portal.dashboard.attention.review') ?? 'Review' }}</a>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (! empty($dashboard['attention']))
            <div class="card erp-card">
                <div class="card-header bg-transparent fw-semibold">{{ __('portal.dashboard.attention.title') }}</div>
                <ul class="list-group list-group-flush">
                    @foreach ($dashboard['attention'] as $item)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>{{ __($item['label']) }}</span>
                            <span>
                                <span class="badge bg-warning text-dark">{{ $item['count'] }}</span>
                                @if ($item['route'] && \Illuminate\Support\Facades\Route::has($item['route']))
                                    <a href="{{ route($item['route']) }}" class="btn btn-sm btn-outline-primary ms-2">{{ __('portal.dashboard.attention.review') ?? 'Review' }}</a>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <div class="col-lg-5">
        <div class="card erp-card">
            <div class="card-header bg-transparent fw-semibold">{{ __('portal.dashboard.actions.title') }}</div>
            <div class="list-group list-group-flush">
                @forelse ($dashboard['quickActions'] as $action)
                    <a href="{{ route($action['route']) }}" class="list-group-item list-group-item-action">
                        {{ __($action['label']) }}
                    </a>
                @empty
                    <div class="list-group-item text-muted">{{ __('portal.dashboard.actions.empty') }}</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
