@extends('layouts.app')

@section('title', $exam->name.' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-0">{{ $exam->name }}</h1>
        <div class="text-muted small">
            {{ $session->name }} · {{ $exam->examType?->name_en }}
            @if($exam->class) · {{ $exam->class->name_en }} @endif
            <span class="badge bg-secondary">{{ $exam->status }}</span>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.exam-sessions.show', $session) }}" class="btn btn-outline-secondary">Back</a>
        @if(auth()->user()->hasPermission('results.view'))
            <a href="{{ route('admin.results.index', [$session, $exam]) }}" class="btn btn-outline-primary">Results</a>
        @endif
        @if(auth()->user()->hasPermission('exams.manage'))
            <a href="{{ route('admin.exams.edit', [$session, $exam]) }}" class="btn btn-outline-secondary">Edit</a>
            <form method="POST" action="{{ route('admin.exams.candidates.generate', [$session, $exam]) }}" onsubmit="return confirm('Generate candidates from active enrollments?')">
                @csrf
                <button class="btn btn-outline-primary">Generate candidates</button>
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

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body p-0">
                <div class="card-body border-bottom d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0">Exam subjects</h2>
                    @if(auth()->user()->hasPermission('exams.manage'))
                        <button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)" data-bs-toggle="modal" data-bs-target="#addSubjectModal">Add subject</button>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr><th>Subject</th><th>Scheduled</th><th>Room</th><th>Components</th><th></th></tr>
                        </thead>
                        <tbody>
                            @forelse ($exam->subjects as $es)
                                <tr>
                                    <td>{{ $es->subject?->name_en }}</td>
                                    <td>{{ $es->scheduled_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                    <td>{{ $es->room?->room_no ?? '—' }}</td>
                                    <td>{{ $es->components->count() }}</td>
                                    <td class="text-end">
                                        @if(auth()->user()->hasPermission('marks.enter'))
                                            <a href="{{ route('admin.marks.sheet', [$session, $exam, $es]) }}" class="btn btn-sm btn-outline-primary">Marks</a>
                                        @endif
                                        @if(auth()->user()->hasPermission('exams.manage'))
                                            <form method="POST" action="{{ route('admin.exams.subjects.destroy', [$session, $exam, $es]) }}" class="d-inline" onsubmit="return confirm('Remove this subject?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Remove</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No subjects added yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 text-muted mb-3">Candidates ({{ $exam->candidates->count() }})</h2>
                <div class="table-responsive" style="max-height:420px;overflow-y:auto">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Roll</th><th>Student</th><th>Admit card</th></tr></thead>
                        <tbody>
                            @forelse ($exam->candidates as $c)
                                <tr>
                                    <td>{{ $c->enrollment?->roll_no ?? '—' }}</td>
                                    <td>{{ $c->enrollment?->student?->profile?->name_en ?? '—' }}</td>
                                    <td><code>{{ $c->admit_card_no ?? '—' }}</code></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">No candidates yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@if(auth()->user()->hasPermission('exams.manage'))
<div class="modal fade" id="addSubjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.exams.subjects.store', [$session, $exam]) }}">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Add subject to exam</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Subject *</label>
                        <select class="form-select" name="subject_id" required>
                            <option value="">— Select —</option>
                            @foreach ($subjects as $s)
                                <option value="{{ $s->id }}">{{ $s->code }} — {{ $s->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Scheduled at</label>
                        <input type="datetime-local" class="form-control" name="scheduled_at">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Room</label>
                        <select class="form-select" name="room_id">
                            <option value="">— None —</option>
                            @foreach ($rooms as $r)
                                <option value="{{ $r->id }}">{{ $r->room_no }} ({{ $r->type }}, cap. {{ $r->capacity }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
