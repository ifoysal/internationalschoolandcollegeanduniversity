@extends('layouts.app')

@section('title', 'Semester results — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Semester results</h1>
    </x-slot>
    <a href="{{ route('admin.transcripts.index') }}" class="btn btn-outline-secondary">Transcripts</a>
</x-page-header>

@foreach ($termsByYear as $yearName => $terms)
    <div class="card erp-card mb-3">
        <div class="card-header"><h2 class="h6 mb-0">{{ $yearName }}</h2></div>
        <div class="list-group list-group-flush">
            @foreach ($terms as $term)
                <a href="{{ route('admin.semester-results.index', $term) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                    <span>{{ $term->name }} <span class="text-muted small">({{ $term->kind }}, seq {{ $term->sequence }})</span></span>
                    <span class="badge bg-secondary">Open</span>
                </a>
            @endforeach
        </div>
    </div>
@endforeach

@if ($termsByYear->isEmpty())
    <div class="alert alert-info">No academic terms found.</div>
@endif
@endsection
