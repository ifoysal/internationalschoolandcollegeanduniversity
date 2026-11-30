@extends('layouts.app')

@section('title', 'Semester results — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-0">Semester results — {{ $term->name }}</h1>
        <div class="text-muted small">{{ $term->academicYear?->name }} · sequence {{ $term->sequence }}</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.transcripts.index') }}" class="btn btn-outline-secondary">Transcripts</a>
        @if(auth()->user()->hasPermission('results.approve'))
            <form method="POST" action="{{ route('admin.semester-results.calculate', $term) }}" onsubmit="return confirm('Recompute semester results for this term from published exam results?')">
                @csrf
                <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Calculate</button>
            </form>
        @endif
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Student</th><th>Program</th><th>GPA</th><th>CGPA</th><th>Credits</th><th>Standing</th></tr>
            </thead>
            <tbody>
                @forelse ($results as $r)
                    <tr>
                        <td>{{ $r->enrollment?->student?->profile?->name_en ?? '—' }}</td>
                        <td>{{ $r->enrollment?->program?->name_en ?? '—' }}</td>
                        <td>{{ $r->gpa ?? '—' }}</td>
                        <td><strong>{{ $r->cgpa ?? '—' }}</strong></td>
                        <td>{{ $r->credits_earned ?? '—' }}</td>
                        <td><span class="badge bg-secondary">{{ $r->standing ? str_replace('_', ' ', ucfirst($r->standing)) : '—' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No semester results yet — run Calculate after publishing exam results.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($results->hasPages())
        <div class="card-body border-top">{{ $results->links() }}</div>
    @endif
</div>
@endsection
