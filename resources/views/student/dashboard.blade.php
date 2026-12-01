@extends('layouts.app')

@section('title', __('portal.portal.student').' — '.config('app.name'))

@section('content')
@php($hasAcademics = $data['students']->isNotEmpty())
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ __('portal.portal.student') }}</h1>
        <p class="text-muted mb-0">
            {{ __('portal.self.welcome') }}, {{ $user->profile?->full_name_en ?? $user->email ?? $user->phone }}.
        </p>
    </div>
</div>

@if (! $hasAcademics && $data['library']['issues']->isEmpty() && $data['library']['reservations']->isEmpty() && $data['library']['fines']->isEmpty() && $data['notices']->isEmpty())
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
            'readRoute' => 'student.notices.read',
        ])
    @endif

    @if ($hasAcademics)
        <h2 class="h6 text-muted text-uppercase mb-3">{{ __('portal.self.my_academics') }}</h2>
        @foreach ($data['students'] as $card)
            @include('self.partials.student-card', ['card' => $card, 'canSubmit' => true])
        @endforeach
    @endif

    @include('self.partials.library-card', ['lib' => $data['library']])
@endif
@endsection
