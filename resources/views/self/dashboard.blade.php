@extends('layouts.app')

@section('title', __('portal.self.title').' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ __('portal.self.title') }}</h1>
        <p class="text-muted mb-0">
            {{ __('portal.self.welcome') }}, {{ $user->profile?->full_name_en ?? $user->email ?? $user->phone }}.
        </p>
    </div>
</div>

@php
    $hasIdentity = $data['students']->isNotEmpty() || $data['children']->isNotEmpty()
        || $data['employee'] !== null || $data['leave']->isNotEmpty()
        || $data['library']['issues']->isNotEmpty() || $data['library']['reservations']->isNotEmpty()
        || $data['library']['fines']->isNotEmpty() || $data['notices']->isNotEmpty();
    $unreadNotices = $data['notices']->whereNull('read_at')->count();
    $bnLocale = app()->getLocale() === 'bn';
@endphp

@if (! $hasIdentity)
    <div class="card erp-card">
        <div class="card-body text-center py-5">
            <p class="text-muted mb-0">{{ __('portal.self.empty') }}</p>
        </div>
    </div>
@else
    @if ($data['notices']->isNotEmpty())
        @include('self.partials.notices-card', [
            'notices' => $data['notices'],
            'unreadNotices' => $unreadNotices,
        ])
    @endif

    @if ($data['students']->isNotEmpty())
        <h2 class="h6 text-muted text-uppercase mb-3">{{ __('portal.self.my_academics') }}</h2>
        @foreach ($data['students'] as $card)
            @include('self.partials.student-card', ['card' => $card])
        @endforeach
    @endif

    @if ($data['children']->isNotEmpty())
        <h2 class="h6 text-muted text-uppercase mb-3">{{ __('portal.self.my_children') }}</h2>
        @foreach ($data['children'] as $card)
            @include('self.partials.student-card', ['card' => $card])
        @endforeach
    @endif

    @if ($data['employee'] !== null)
        @include('self.partials.employee-card', ['emp' => $data['employee']])
    @endif

    @include('self.partials.library-card', ['lib' => $data['library']])

    @include('self.partials.leave-card', [
        'leave' => $data['leave'],
        'canApply' => $data['employee'] !== null
            && auth()->user()->hasPermission('leave.apply')
            && $data['employee']['leaveTypes']->isNotEmpty(),
        'leaveTypes' => $data['employee']['leaveTypes'] ?? collect(),
    ])
@endif
@endsection
