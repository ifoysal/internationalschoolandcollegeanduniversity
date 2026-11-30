@extends('layouts.app')

@section('title', 'Mark entry — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-0">Mark entry — {{ $examSubject->subject?->name_en }}</h1>
        <div class="text-muted small">
            {{ $exam->name }} · {{ $session->name }}
            @if($submission) · Sheet submitted {{ $submission->submitted_at?->diffForHumans() }} @endif
        </div>
    </div>
    <a href="{{ route('admin.exams.show', [$session, $exam]) }}" class="btn btn-outline-secondary">Back to exam</a>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

@if($examSubject->components->isEmpty())
    <div class="alert alert-warning">This exam subject has no assessment components. Set an assessment scheme on the exam, then re-add the subject.</div>
@elseif($exam->candidates->isEmpty())
    <div class="alert alert-warning">No candidates yet — generate candidates from the exam page first.</div>
@else
<form method="POST" action="{{ route('admin.marks.update', [$session, $exam, $examSubject]) }}">
    @csrf @method('PUT')
    <fieldset {{ $editable ? '' : 'disabled' }}>
    <div class="card erp-card">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0" style="min-width:900px">
                <thead>
                    <tr>
                        <th style="position:sticky;left:0;background:#fff">Student</th>
                        <th class="text-center" style="width:130px">Status</th>
                        @foreach ($examSubject->components as $ac)
                            <th class="text-center">{{ $ac->component?->name }}<br><small class="text-muted">max {{ $ac->max_marks }}</small></th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($exam->candidates as $candidate)
                        @php
                            $enrollment = $candidate->enrollment;
                            $existing = $examSubject->components->map(fn($ac) => $entries->get($candidate->id.'|'.$ac->component_id));
                            $currentStatus = $existing->first()?->mark_status ?? 'entered';
                        @endphp
                        <tr>
                            <td style="position:sticky;left:0;background:#fff">
                                {{ $enrollment?->student?->profile?->name_en ?? '—' }}
                                <div class="text-muted small">{{ $enrollment?->roll_no }}</div>
                            </td>
                            <td class="text-center">
                                <select class="form-select form-select-sm" name="statuses[{{ $candidate->id }}]" style="width:110px;margin:auto">
                                    @foreach ($markStatuses as $st)
                                        <option value="{{ $st }}" @selected(old("statuses.{$candidate->id}", $currentStatus) === $st)>{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                            </td>
                            @foreach ($examSubject->components as $i => $ac)
                                @php($entry = $existing[$i])
                                <td class="text-center">
                                    <input type="number" step="0.01" min="0" max="{{ $ac->max_marks }}"
                                        class="form-control form-control-sm mx-auto" style="width:90px"
                                        name="marks[{{ $candidate->id }}][{{ $ac->component_id }}]"
                                        value="{{ old("marks.{$candidate->id}.{$ac->component_id}", $entry?->marks) }}">
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    </fieldset>

    @if($editable && auth()->user()->hasPermission('marks.enter'))
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save marks</button>
        </div>
    @endif
</form>

<div class="row g-4 mt-1">
    <div class="col-lg-6">
        @if(auth()->user()->hasPermission('marks.enter') && $editable)
        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 text-muted mb-3">Submit sheet</h2>
                <form method="POST" action="{{ route('admin.marks.submit', [$session, $exam, $examSubject]) }}">
                    @csrf
                    <button class="btn btn-outline-primary">{{ $submission ? 'Resubmit sheet' : 'Submit for moderation' }}</button>
                </form>
            </div>
        </div>
        @endif
    </div>
    <div class="col-lg-6">
        @if(auth()->user()->hasPermission('marks.moderate'))
        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 text-muted mb-3">Moderation</h2>
                <form method="POST" action="{{ route('admin.marks.moderate', [$session, $exam, $examSubject]) }}" class="row g-2">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label mb-1">Delta</label>
                        <input type="number" step="0.01" class="form-control form-control-sm" name="delta" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label mb-1">Reason *</label>
                        <input type="text" class="form-control form-control-sm" name="reason" required>
                    </div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-warning">Record moderation</button></div>
                </form>
                @if($moderations->isNotEmpty())
                    <ul class="list-unstyled small mt-3 mb-0">
                        @foreach ($moderations as $m)
                            <li class="border-top py-1">
                                <strong>{{ $m->delta > 0 ? '+' : '' }}{{ $m->delta }}</strong> — {{ $m->reason }}
                                <span class="text-muted">({{ $m->moderatedBy?->email }}, {{ $m->created_at->diffForHumans() }})</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
        @endif
    </div>
</div>
@endif
@endsection
