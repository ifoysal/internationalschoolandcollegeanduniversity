@extends('layouts.app')

@section('title', __('portal.self.result_card').' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ __('portal.self.result_card') }}</h1>
        <p class="text-muted mb-0">
            {{ $exam->name }} · {{ $exam->session?->name }}
        </p>
    </div>
    <a href="{{ route('self.dashboard') }}" class="btn btn-outline-secondary btn-sm">{{ __('portal.self.back') }}</a>
</div>

<div class="card erp-card">
    <div class="card-body">
        <div class="row mb-4 small">
            <div class="col-md-4">
                <div class="text-muted">{{ __('portal.self.student') }}</div>
                <div class="fw-semibold">{{ $student->profile?->name_en ?? $student->student_no }}</div>
                <div class="text-muted">{{ $student->student_no }}</div>
            </div>
            <div class="col-md-4">
                <div class="text-muted">{{ __('portal.self.exam') }}</div>
                <div>{{ $exam->name }}</div>
                <div class="text-muted">{{ $exam->examType?->name_en ?? '' }}</div>
            </div>
            <div class="col-md-4">
                <div class="text-muted">{{ __('portal.self.result') }}</div>
                <div>
                    @if ($overall?->gpa !== null) GPA <strong>{{ $overall->gpa }}</strong> @endif
                    @if ($overall?->result_status) · {{ $overall->result_status }} @endif
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('portal.self.subject') }}</th>
                        <th class="text-end">{{ __('portal.self.total_marks') }}</th>
                        <th>{{ __('portal.self.grade') }}</th>
                        <th>{{ __('portal.self.grade_point') }}</th>
                        <th>{{ __('portal.self.result') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($subjectResults as $i => $sr)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $sr->examSubject?->subject?->name_en ?? '—' }}</td>
                            <td class="text-end">{{ $sr->total_marks ?? '—' }}</td>
                            <td>{{ $sr->letter ?? '—' }}</td>
                            <td>{{ $sr->grade_point ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $sr->is_pass ? 'bg-success' : 'bg-danger' }}">
                                    {{ $sr->is_pass ? __('portal.self.pass') : __('portal.self.fail') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted text-center py-4">{{ __('portal.self.no_subject_results') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
