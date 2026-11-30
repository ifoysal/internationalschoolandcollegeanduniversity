@extends('layouts.app')

@section('title', $session->name.' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ $session->name }}</h1>
        <div class="text-muted small">
            {{ $session->academicYear?->name }} · {{ $session->campus?->name_en }}
            · {{ $session->opens_on?->format('d M Y') ?? '—' }} → {{ $session->closes_on?->format('d M Y') ?? '—' }}
        </div>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <span class="badge text-bg-{{ $session->status === 'open' ? 'success' : ($session->status === 'closed' ? 'secondary' : 'warning') }}">{{ ucfirst($session->status) }}</span>
        @if(auth()->user()->hasPermission('admissions.manage'))
            <a href="{{ route('admin.admission-sessions.edit', $session) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
        @endif
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="card erp-card mb-4">
    <div class="card-header fw-semibold">Circulars ({{ $session->circulars->count() }})</div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr>
                <th>Program</th><th>Class</th><th>Seats</th><th>Fee (BDT)</th><th>Status</th><th>Applications</th><th></th>
            </tr></thead>
            <tbody>
            @forelse ($session->circulars as $c)
                <tr>
                    <td>{{ $c->program?->name_en }}</td>
                    <td>{{ $c->class?->name ?? '—' }}</td>
                    <td>{{ $c->seats ?? '—' }}</td>
                    <td>{{ $c->fee_poisha !== null ? number_format($c->fee_poisha / 100, 2) : '—' }}</td>
                    <td><span class="badge text-bg-{{ $c->status === 'open' ? 'success' : ($c->status === 'closed' ? 'secondary' : 'warning') }}">{{ ucfirst($c->status) }}</span></td>
                    <td>{{ $c->applications->count() }}</td>
                    <td class="text-end">
                        @if(auth()->user()->hasPermission('admissions.manage'))
                            <form method="POST" action="{{ route('admin.admission-sessions.circulars.status', [$session, $c]) }}" class="d-inline">
                                @csrf
                                <select name="status" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()">
                                    @foreach (['open', 'closed', 'suspended'] as $st)
                                        <option value="{{ $st }}" @selected($c->status === $st)>{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No circulars yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card erp-card mb-4">
    <div class="card-header fw-semibold">Test schedules ({{ $session->testSchedules->count() }})</div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Name</th><th>Date</th><th>Time</th><th>Max marks</th></tr></thead>
            <tbody>
            @forelse ($session->testSchedules->sortBy('test_date') as $t)
                <tr>
                    <td>{{ $t->name }}</td>
                    <td>{{ $t->test_date?->format('d M Y') }}</td>
                    <td>{{ $t->starts_at ? \Illuminate\Support\Str::substr($t->starts_at, 0, 5) : '—' }}</td>
                    <td>{{ $t->max_marks }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-3">No tests scheduled.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if(auth()->user()->hasPermission('admissions.manage'))
    <div class="card-body border-top">
        <form method="POST" action="{{ route('admin.admission-sessions.test-schedules.store', $session) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-4">
                <label class="form-label">Test name</label>
                <input type="text" name="name" class="form-control" required placeholder="e.g. Admission test">
            </div>
            <div class="col-md-3">
                <label class="form-label">Date</label>
                <input type="date" name="test_date" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Time</label>
                <input type="time" name="starts_at" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label">Max marks</label>
                <input type="number" name="max_marks" min="1" value="100" class="form-control" required>
            </div>
            <div class="col-md-1">
                <button class="btn btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add</button>
            </div>
        </form>
    </div>
    @endif
</div>

<div class="card erp-card mb-4">
    <div class="card-header fw-semibold">Merit lists ({{ $session->meritLists->count() }})</div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Name</th><th>Circular</th><th>Status</th><th>Entries</th><th></th></tr></thead>
            <tbody>
            @forelse ($session->meritLists as $ml)
                <tr>
                    <td><a href="{{ route('admin.admission-sessions.merit-lists.show', [$session, $ml]) }}">{{ $ml->name }}</a></td>
                    <td>{{ $ml->circular?->program?->name_en ?? 'All circulars' }}</td>
                    <td><span class="badge text-bg-{{ $ml->status === 'published' ? 'success' : 'secondary' }}">{{ ucfirst($ml->status) }}</span></td>
                    <td>{{ $ml->items()->count() }}</td>
                    <td class="text-end">
                        @if(auth()->user()->hasPermission('admissions.manage'))
                            <form method="POST" action="{{ route('admin.admission-sessions.merit-lists.generate', [$session, $ml]) }}" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary">{{ $ml->items()->count() ? 'Regenerate' : 'Generate' }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-3">No merit lists.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if(auth()->user()->hasPermission('admissions.manage'))
    <div class="card-body border-top">
        <form method="POST" action="{{ route('admin.admission-sessions.merit-lists.store', $session) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-6">
                <label class="form-label">List name</label>
                <input type="text" name="name" class="form-control" required placeholder="e.g. Merit list — Science">
            </div>
            <div class="col-md-5">
                <label class="form-label">Circular (optional — blank = whole session)</label>
                <select name="circular_id" class="form-select">
                    <option value="">All circulars</option>
                    @foreach ($session->circulars as $c)
                        <option value="{{ $c->id }}">{{ $c->program?->name_en }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <button class="btn btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">Create</button>
            </div>
        </form>
    </div>
    @endif
</div>

@if(auth()->user()->hasPermission('admissions.manage'))
<div class="card erp-card">
    <div class="card-header fw-semibold">Add circular</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.admission-sessions.circulars.store', $session) }}" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-3">
                <label class="form-label">Program</label>
                <select name="program_id" class="form-select" required>
                    <option value="">Select…</option>
                    @foreach ($programs as $p)
                        <option value="{{ $p->id }}" @selected(old('program_id') == $p->id)>{{ $p->code }} — {{ $p->name_en }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Seats</label>
                <input type="number" name="seats" min="1" class="form-control" value="{{ old('seats') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Fee (poisha)</label>
                <input type="number" name="fee_poisha" min="0" class="form-control" value="{{ old('fee_poisha') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    @foreach (['open', 'closed', 'suspended'] as $st)
                        <option value="{{ $st }}" @selected(old('status', 'open') === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add circular</button>
            </div>
            <div class="col-12">
                <label class="form-label">Rules / eligibility notes</label>
                <textarea name="rules_text" class="form-control" rows="2">{{ old('rules_text') }}</textarea>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
