@extends('layouts.app')

@section('title', __('portal.teacher.attendance_title').' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-0">
            {{ __('portal.teacher.attendance_title') }} — {{ $session->section?->class?->name_en }} / {{ $session->section?->name }}
            <span class="badge {{ $session->status === 'open' ? 'bg-success' : 'bg-secondary' }} align-middle">{{ __('portal.teacher.'.$session->status) }}</span>
        </h1>
        <p class="text-muted mb-0 mt-1">
            {{ $session->session_date?->toDateString() }} · {{ $session->subject?->name_en ?? __('portal.teacher.general_subject') }} · {{ $session->campus?->name_en }}
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('teacher.attendance.index') }}" class="btn btn-outline-secondary">{{ __('portal.teacher.back') }}</a>
        @if ($session->status === 'open')
            <form method="POST" action="{{ route('teacher.attendance.close', $session) }}" onsubmit="return confirm('{{ __('portal.teacher.confirm_close') }}')">
                @csrf
                <button class="btn btn-outline-danger">{{ __('portal.teacher.close_session') }}</button>
            </form>
        @endif
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif

<div class="card erp-card">
    <div class="card-body p-0">
        <form method="POST" action="{{ route('teacher.attendance.update', $session) }}" @if ($session->status !== 'open') onsubmit="return false;" @endif>
            @csrf @method('PUT')
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:90px">{{ __('portal.teacher.roll') }}</th>
                            <th>{{ __('portal.teacher.student') }}</th>
                            <th>{{ __('portal.teacher.student_no') }}</th>
                            @foreach ($statuses as $st)
                                <th class="text-center" style="width:110px">{{ __('portal.teacher.'.$st) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($enrollments as $enrollment)
                            @php($record = $records->get($enrollment->id))
                            <tr>
                                <td>{{ $enrollment->roll_no ?? '—' }}</td>
                                <td>{{ $enrollment->student?->profile?->name_en ?? '—' }}</td>
                                <td><code>{{ $enrollment->student?->student_no }}</code></td>
                                @foreach ($statuses as $st)
                                    <td class="text-center">
                                        @if ($session->status === 'open')
                                            <input type="radio" class="form-check-input" name="marks[{{ $enrollment->id }}]" value="{{ $st }}"
                                                @checked(old("marks.{$enrollment->id}", $record?->status) === $st)>
                                        @elseif (($record?->status ?? null) === $st)
                                            <span class="badge bg-primary">{{ __('portal.teacher.'.$st) }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">—</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($session->status === 'open')
                <div class="p-3 border-top">
                    <button type="submit" class="btn btn-primary">{{ __('portal.teacher.save') }}</button>
                </div>
            @endif
        </form>
    </div>
</div>
@endsection
