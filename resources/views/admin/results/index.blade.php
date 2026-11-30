@extends('layouts.app')

@section('title', 'Results — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-0">Results — {{ $exam->name }}</h1>
        <div class="text-muted small">{{ $session->name }} · {{ $exam->examType?->name_en }}</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.exams.show', [$session, $exam]) }}" class="btn btn-outline-secondary">Back to exam</a>
        <a href="{{ route('admin.result-corrections.index', [$session, $exam]) }}" class="btn btn-outline-warning">Corrections</a>
        @if(auth()->user()->hasPermission('exams.manage'))
            <form method="POST" action="{{ route('admin.results.calculate', [$session, $exam]) }}" onsubmit="return confirm('Recalculate all results for this exam?')">
                @csrf
                <button class="btn btn-outline-primary">Calculate results</button>
            </form>
        @endif
        @if(auth()->user()->hasPermission('results.approve') && $results->isNotEmpty())
            <form method="POST" action="{{ route('admin.results.publish', [$session, $exam]) }}" onsubmit="return confirm('Publish results for this exam?')">
                @csrf
                <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                    {{ $publication?->published_at ? 'Republish' : 'Publish results' }}
                </button>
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

@if($publication?->published_at)
    <div class="alert alert-info py-2">Published {{ $publication->published_at->diffForHumans() }} by {{ $publication->approvedBy?->email ?? 'system' }}.</div>
@endif

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Roll</th>
                    @foreach ($exam->subjects as $es)
                        <th class="text-center">{{ $es->subject?->code }}</th>
                    @endforeach
                    <th class="text-center">Total</th>
                    <th class="text-center">GPA</th>
                    <th class="text-center">Result</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($exam->candidates as $candidate)
                    @php
                        $er = $results->get($candidate->id);
                        $subs = $subjectResults->get($candidate->id, collect())->keyBy('exam_subject_id');
                    @endphp
                    <tr>
                        <td>{{ $candidate->enrollment?->student?->profile?->name_en ?? '—' }}</td>
                        <td>{{ $candidate->enrollment?->roll_no ?? '—' }}</td>
                        @foreach ($exam->subjects as $es)
                            @php($sr = $subs->get($es->id))
                            <td class="text-center">
                                @if($sr)
                                    {{ $sr->total_marks }} <small class="text-muted">({{ $sr->letter ?? '—' }})</small>
                                @else — @endif
                            </td>
                        @endforeach
                        <td class="text-center">{{ $er?->total_marks ?? '—' }}</td>
                        <td class="text-center">{{ $er?->gpa ?? '—' }}</td>
                        <td class="text-center">
                            @if($er)
                                <span class="badge {{ $er->result_status === 'pass' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($er->result_status) }}</span>
                            @else — @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ 4 + $exam->subjects->count() }}" class="text-center text-muted py-4">No candidates.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
