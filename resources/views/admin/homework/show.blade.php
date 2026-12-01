@extends('layouts.app')

@section('title', 'Submissions — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <div>
            <h1 class="h4 mb-0">{{ $homework->title }}</h1>
            <div class="text-muted small">
                {{ $homework->section?->class?->name_en }} / {{ $homework->section?->name }} · {{ $homework->subject?->name_en }}
                · due {{ $homework->due_on?->toDateString() ?? '—' }}
            </div>
        </div>
    </x-slot>
    <a href="{{ route('admin.homework.index') }}" class="btn btn-outline-secondary">Back</a>
</x-page-header>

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
                <tr><th>Roll</th><th>Student</th><th>Submitted</th><th>Marks</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($enrollments as $enrollment)
                    @php($sub = $submissions->get($enrollment->id))
                    <tr>
                        <td>{{ $enrollment->roll_no ?? '—' }}</td>
                        <td>{{ $enrollment->student?->profile?->name_en ?? '—' }}</td>
                        <td>{{ $sub?->submitted_at?->format('Y-m-d H:i') ?? '—' }}</td>
                        <td>{{ $sub?->marks ?? '—' }}</td>
                        <td><span class="badge bg-secondary">{{ $sub ? ucfirst($sub->status) : 'Not submitted' }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('teaching.manage'))
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#grade-{{ $enrollment->id }}">
                                    {{ $sub ? 'Grade' : 'Record' }}
                                </button>
                            @endif
                        </td>
                    </tr>
                    @if(auth()->user()->hasPermission('teaching.manage'))
                        <tr>
                            <td colspan="6" class="p-0">
                                <div class="modal fade" id="grade-{{ $enrollment->id }}" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form class="modal-content" method="POST" action="{{ $sub ? route('admin.homework.submissions.grade', [$homework, $sub]) : route('admin.homework.submissions.store', $homework) }}">
                                            @csrf
                                            @if (! $sub)<input type="hidden" name="enrollment_id" value="{{ $enrollment->id }}">@endif
                                            <div class="modal-header"><h5 class="modal-title">Submission — {{ $enrollment->student?->profile?->name_en }}</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Marks</label>
                                                    <input type="number" step="0.01" min="0" max="10000" name="marks" class="form-control" value="{{ $sub?->marks }}">
                                                </div>
                                                <div>
                                                    <label class="form-label">Status</label>
                                                    <select name="status" class="form-select">
                                                        @foreach (['submitted' => 'Submitted', 'graded' => 'Graded', 'returned' => 'Returned'] as $v => $l)
                                                            <option value="{{ $v }}" @selected(($sub?->status ?? 'submitted') === $v)>{{ $l }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button class="btn btn-primary">Save</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endif
                @empty
                    <x-table-empty :colspan="6">
                        No active enrollments in this section.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
