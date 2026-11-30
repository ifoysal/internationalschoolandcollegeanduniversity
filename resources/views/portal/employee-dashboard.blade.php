@extends('layouts.app')

@section('title', __('portal.portal.'.$portalKey).' — '.config('app.name'))

@section('content')
@php
    $readRoute = $portalKey.'.notices.read';
    $leaveRoute = $portalKey.'.leave.store';
    $emp = $data['employee'];
    $hasContent = $emp !== null || $data['leave']->isNotEmpty() || $data['notices']->isNotEmpty();
    $canApplyLeave = $emp !== null
        && auth()->user()->hasPermission('leave.apply')
        && $emp['leaveTypes']->isNotEmpty();
@endphp
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ __('portal.portal.'.$portalKey) }}</h1>
        <p class="text-muted mb-0">
            {{ __('portal.self.welcome') }}, {{ $user->profile?->full_name_en ?? $user->email ?? $user->phone }}.
        </p>
    </div>
</div>

@if (! $hasContent)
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
            'readRoute' => $readRoute,
        ])
    @endif

    @if ($emp !== null)
        @include('self.partials.employee-card', ['emp' => $emp])
    @endif

    @include('self.partials.leave-card', [
        'leave' => $data['leave'],
        'canApply' => $canApplyLeave,
        'leaveTypes' => $emp['leaveTypes'] ?? collect(),
        'leaveRoute' => $leaveRoute,
    ])
@endif
@endsection
