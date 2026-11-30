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
        @if($session->status === 'open' && auth()->user()->hasPermission('attendance.manage'))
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
        <form method="POST" action="{{ route('admin.attendance.update', $session) }}">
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
                                        @if($session->status === 'open' && auth()->user()->hasPermission('attendance.manage'))
                                            <input type="radio" class="form-check-input" name="marks[{{ $enrollment->id }}]" value="{{ $st }}"
                                                @checked(old("marks.{$enrollment->id}", $record?->status) === $st)>
                                        @else
                                            @if(($record?->status ?? null) === $st) <span class="badge bg-primary">{{ ucfirst($st) }}</span> @endif
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ 3 + count($statuses) }}" class="text-center text-muted py-4">No active enrollments in this section.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($session->status === 'open' && auth()->user()->hasPermission('attendance.manage') && $enrollments->isNotEmpty())
                <div class="card-body border-top d-flex gap-2">
                    <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save attendance</button>
                </div>
            @endif
        </form>
    </div>
</div>
@endsection
