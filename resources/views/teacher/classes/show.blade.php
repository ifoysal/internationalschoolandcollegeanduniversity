@extends('layouts.app')

@section('title', __('portal.teacher.classes_title').' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">
            {{ $assignment->class?->name_en }} / {{ $assignment->section?->name }}
            — {{ $assignment->subject?->name_en ?? __('portal.teacher.general_subject') }}
        </h1>
        <p class="text-muted mb-0">
            {{ $assignment->academicYear?->name }} · {{ $assignment->campus?->name_en }}
        </p>
    </div>
    <a href="{{ route('teacher.classes.index') }}" class="btn btn-outline-secondary">{{ __('portal.teacher.back') }}</a>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card erp-card h-100">
            <div class="card-body p-0">
                <div class="px-3 py-2 border-bottom fw-semibold">{{ __('portal.teacher.roster') }} ({{ $enrollments->count() }})</div>
                <div class="table-responsive" style="max-height:420px;overflow:auto">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th style="width:70px">{{ __('portal.teacher.roll') }}</th><th>{{ __('portal.teacher.student') }}</th><th>{{ __('portal.teacher.student_no') }}</th></tr></thead>
                        <tbody>
                            @forelse ($enrollments as $e)
                                <tr>
                                    <td>{{ $e->roll_no ?? '—' }}</td>
                                    <td>{{ $e->student?->profile?->name_en ?? '—' }}</td>
                                    <td><code>{{ $e->student?->student_no }}</code></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">—</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card erp-card mb-3">
            <div class="card-body p-0">
                <div class="px-3 py-2 border-bottom fw-semibold">{{ __('portal.teacher.recent_sessions') }}</div>
                <ul class="list-group list-group-flush">
                    @forelse ($sessions as $s)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <a href="{{ route('teacher.attendance.show', $s) }}">{{ $s->session_date?->toDateString() }}</a>
                            <span class="badge {{ $s->status === 'open' ? 'bg-success' : 'bg-secondary' }}">{{ __('portal.teacher.'.$s->status) }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">{{ __('portal.teacher.no_sessions') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="card erp-card">
            <div class="card-body p-0">
                <div class="px-3 py-2 border-bottom fw-semibold">{{ __('portal.teacher.homework') }}</div>
                <ul class="list-group list-group-flush">
                    @forelse ($homework as $h)
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-semibold">{{ $h->title }}</div>
                                    @if ($h->due_on)
                                        <div class="small text-muted">{{ $h->due_on->toDateString() }}</div>
                                    @endif
                                </div>
                                <a href="{{ route('teacher.homework.show', $h) }}" class="btn btn-sm btn-outline-primary">{{ __('portal.teacher.grade') }}</a>
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">—</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
