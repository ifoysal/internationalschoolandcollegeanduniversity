@extends('layouts.app')

@section('title', 'Attendance — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">
        Attendance — {{ $session->section?->class?->name_en }} / {{ $session->section?->name }}
        <span class="badge {{ $session->status === 'open' ? 'bg-success' : 'bg-secondary' }} align-middle">{{ $session->status }}</span>
    </h1>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.attendance.index') }}" class="btn btn-outline-secondary">Back</a>
        @if($editable)
            <form method="POST" action="{{ route('admin.attendance.close', $session) }}" onsubmit="return confirm('Close this session? Marks can no longer be edited.')">
                @csrf
                <button class="btn btn-outline-danger">Close session</button>
            </form>
        @endif
    </div>
</div>

<div class="card erp-card mb-3">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-md-2">Date</dt><dd class="col-md-4">{{ $session->session_date->toDateString() }}</dd>
            <dt class="col-md-2">Campus</dt><dd class="col-md-4">{{ $session->campus?->name_en }}</dd>
            <dt class="col-md-2">Subject</dt><dd class="col-md-4">{{ $session->subject?->name_en ?? 'General' }}</dd>
            <dt class="col-md-2">Teacher</dt><dd class="col-md-4">{{ $session->employee?->user?->profile?->full_name_en ?? $session->employee?->employee_no ?? '—' }}</dd>
        </dl>
    </div>
</div>

<div class="card erp-card">
    <div class="card-body p-0">
        @if (session('status'))
            <div class="alert alert-success m-3 py-2 mb-0">{{ session('status') }}</div>
        @endif
        <form method="POST" action="{{ route('admin.attendance.update', $session) }}" @if(!$editable) onsubmit="return false;" @endif>
            @csrf @method('PUT')
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:90px">Roll</th>
                            <th>Student</th>
                            <th>Student no.</th>
                            @foreach ($statuses as $st)
                                <th class="text-center" style="width:110px">{{ ucfirst($st) }}</th>
                            @endforeach
                            @if($canRequestCorrection)<th style="width:90px"></th>@endif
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
                                        @if($editable)
                                            <input type="radio" class="form-check-input" name="marks[{{ $enrollment->id }}]" value="{{ $st }}"
                                                @checked(old("marks.{$enrollment->id}", $record?->status) === $st)>
                                        @else
                                            @if(($record?->status ?? null) === $st) <span class="badge bg-primary">{{ ucfirst($st) }}</span> @endif
                                        @endif
                                    </td>
                                @endforeach
                                @if($canRequestCorrection)
                                    <td class="text-center">
                                        @if($record && $session->status === 'closed')
                                            <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#corr-{{ $record->id }}">Fix</button>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ 3 + count($statuses) + ($canRequestCorrection ? 1 : 0) }}" class="text-center text-muted py-4">No active enrollments in this section.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($editable && $enrollments->isNotEmpty())
                <div class="card-body border-top d-flex gap-2">
                    <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save attendance</button>
                </div>
            @endif
        </form>
    </div>
</div>

@if($canRequestCorrection)
    @foreach ($records as $record)
        <div class="modal fade" id="corr-{{ $record->id }}" tabindex="-1">
            <div class="modal-dialog">
                <form class="modal-content" method="POST" action="{{ route('admin.attendance-corrections.store', $record) }}">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Request correction</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <p class="mb-2">Current status: <strong>{{ $record->status }}</strong></p>
                        <div class="mb-3">
                            <label class="form-label">New status</label>
                            <select name="new_status" class="form-select" required>
                                @foreach ($statuses as $st)
                                    <option value="{{ $st }}" @selected($st === $record->status)>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Reason</label>
                            <textarea name="reason" class="form-control" rows="3" required maxlength="2000"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-warning">Submit request</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endif
@endsection
