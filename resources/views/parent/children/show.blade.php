@extends('layouts.app')

@section('title', ($card['student']->profile?->name_en ?? $card['student']->student_no').' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="{{ route('parent.children.index') }}" class="btn btn-sm btn-outline-secondary mb-2">&larr; {{ __('portal.self.back') }}</a>
        <h1 class="h4 mb-1">{{ $card['student']->profile?->name_en ?? $card['student']->student_no }}</h1>
        <p class="text-muted mb-0">{{ $card['student']->student_no }}</p>
    </div>
</div>

@include('self.partials.student-card', ['card' => $card])
@endsection
