@extends('layouts.app')

@section('title', __('portal.teacher.homework').' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ $homework->title }}</h1>
        <p class="text-muted mb-0">
            {{ $homework->section?->class?->name_en }} / {{ $homework->section?->name }}
            — {{ $homework->subject?->name_en ?? '—' }}
            @if ($homework->due_on) · {{ __('portal.teacher.due') }}: {{ $homework->due_on->toDateString() }} @endif
        </p>
        @if ($homework->description)
            <p class="mt-2 mb-0">{{ $homework->description }}</p>
        @endif
    </div>
    <a href="{{ route('teacher.classes.index') }}" class="btn btn-outline-secondary">{{ __('portal.teacher.back') }}</a>
</div>

<div class="card erp-card">
    <div class="card-body p-0">
        <form method="POST" action="{{ route('teacher.homework.grade', $homework) }}">
            @csrf
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:70px">{{ __('portal.teacher.roll') }}</th>
                            <th>{{ __('portal.teacher.student') }}</th>
                            <th>{{ __('portal.teacher.my_submission') }}</th>
                            <th style="width:130px">{{ __('portal.teacher.marks') }}</th>
                            <th style="width:150px">{{ __('portal.self.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($enrollments as $e)
                            @php($sub = $submissions->get($e->id))
                            <tr>
                                <td>{{ $e->roll_no ?? '—' }}</td>
                                <td>
                                    {{ $e->student?->profile?->name_en ?? '—' }}
                                    <code class="small">{{ $e->student?->student_no }}</code>
                                    @if ($sub?->submitted_at)
                                        <div class="small text-muted">{{ $sub->submitted_at->format('d M Y H:i') }}</div>
                                    @endif
                                </td>
                                <td class="small">
                                    @if ($sub)
                                        <span class="badge {{ $sub->status === 'graded' ? 'bg-success' : ($sub->status === 'returned' ? 'bg-warning text-dark' : 'bg-info text-dark') }}">{{ __('portal.self.'.$sub->status) }}</span>
                                    @else
                                        <span class="text-muted">{{ __('portal.self.not_submitted') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" max="10000"
                                        name="entries[{{ $e->id }}][marks]"
                                        value="{{ $sub?->marks }}"
                                        class="form-control form-control-sm">
                                </td>
                                <td>
                                    <select name="entries[{{ $e->id }}][status]" class="form-select form-select-sm">
                                        @foreach ($statuses as $st)
                                            <option value="{{ $st }}" @selected(($sub?->status ?? 'submitted') === $st)>{{ __('portal.self.'.$st) }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">—</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($enrollments->isNotEmpty())
                <div class="px-3 py-2 border-top">
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('portal.teacher.save_grades') }}</button>
                </div>
            @endif
        </form>
    </div>
</div>
@endsection
