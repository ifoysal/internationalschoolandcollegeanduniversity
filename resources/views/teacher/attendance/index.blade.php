@extends('layouts.app')

@section('title', __('portal.teacher.attendance_title').' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ __('portal.teacher.attendance_title') }}</h1>
        <p class="text-muted mb-0">{{ __('portal.teacher.attendance_subtitle') }}</p>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="card erp-card mb-3">
    <div class="card-body">
        <form method="POST" action="{{ route('teacher.attendance.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-5">
                <label class="form-label small">{{ __('portal.teacher.select_class') }}</label>
                <select name="teacher_assignment_id" class="form-select" required>
                    <option value="">—</option>
                    @foreach ($assignments->whereNotNull('section_id') as $a)
                        <option value="{{ $a->id }}" @selected(old('teacher_assignment_id') === $a->id)>
                            {{ $a->class?->name_en }} / {{ $a->section?->name }} — {{ $a->subject?->name_en ?? __('portal.teacher.general_subject') }} ({{ $a->academicYear?->name }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">{{ __('portal.teacher.session_date') }}</label>
                <input type="date" name="session_date" class="form-control" value="{{ old('session_date', now()->toDateString()) }}" required>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">{{ __('portal.teacher.create') }}</button>
            </div>
        </form>
    </div>
</div>

<div class="card erp-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('portal.teacher.date') }}</th>
                        <th>{{ __('portal.teacher.class') }}</th>
                        <th>{{ __('portal.teacher.section') }}</th>
                        <th>{{ __('portal.teacher.subject') }}</th>
                        <th>{{ __('portal.teacher.status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sessions as $s)
                        <tr>
                            <td>{{ $s->session_date?->toDateString() }}</td>
                            <td>{{ $s->section?->class?->name_en ?? '—' }}</td>
                            <td>{{ $s->section?->name ?? '—' }}</td>
                            <td>{{ $s->subject?->name_en ?? __('portal.teacher.general_subject') }}</td>
                            <td><span class="badge {{ $s->status === 'open' ? 'bg-success' : 'bg-secondary' }}">{{ __('portal.teacher.'.$s->status) }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('teacher.attendance.show', $s) }}" class="btn btn-sm btn-outline-primary">{{ $s->status === 'open' ? __('portal.teacher.save') : __('portal.teacher.view_class') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">{{ __('portal.teacher.no_sessions') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($sessions->hasPages())
        <div class="card-footer">{{ $sessions->links() }}</div>
    @endif
</div>
@endsection
