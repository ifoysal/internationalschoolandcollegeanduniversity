@extends('layouts.app')

@section('title', 'Class routine — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-0">{{ $routine->name }}</h1>
        <div class="text-muted small">
            {{ $routine->campus?->name_en }} · {{ $routine->academicYear?->name }} · {{ $routine->section?->class?->name_en }} / {{ $routine->section?->name }}
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.routines.index') }}" class="btn btn-outline-secondary">Back</a>
        @if(auth()->user()->hasPermission('teaching.manage'))
            <a href="{{ route('admin.routines.edit', $routine) }}" class="btn btn-outline-secondary">Edit</a>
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
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0 text-center">
            <thead>
                <tr>
                    <th style="width:80px">Period</th>
                    @foreach ($weekdays as $day => $label)
                        <th>{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @for($p = 1; $p <= $maxPeriod; $p++)
                    <tr>
                        <th class="table-light">P{{ $p }}</th>
                        @foreach ($weekdays as $day => $label)
                            @php($period = $grid->get($day)?->get($p)?->first())
                            <td class="text-start" style="min-width:170px">
                                @if($period)
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="fw-semibold">{{ $period->subject?->name_en ?? '—' }}</div>
                                            <div class="small text-muted">
                                                {{ $period->employee?->user?->profile?->full_name_en ?? $period->employee?->employee_no ?? '' }}
                                                @if($period->room) · {{ $period->room->room_no }} @endif
                                            </div>
                                            @if($period->starts_at || $period->ends_at)
                                                <div class="small text-muted">{{ $period->starts_at?->format('H:i') }}–{{ $period->ends_at?->format('H:i') }}</div>
                                            @endif
                                        </div>
                                        @if(auth()->user()->hasPermission('teaching.manage'))
                                            <form method="POST" action="{{ route('admin.routines.periods.destroy', [$routine, $period]) }}" onsubmit="return confirm('Remove this period?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-link text-danger p-0" title="Remove">&times;</button>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endfor
            </tbody>
        </table>
    </div>
</div>

@if(auth()->user()->hasPermission('teaching.manage'))
<div class="card erp-card">
    <div class="card-body">
        <h2 class="h6 text-muted mb-3">Add period</h2>
        <form method="POST" action="{{ route('admin.routines.periods.store', $routine) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-2">
                <label class="form-label mb-1">Weekday *</label>
                <select class="form-select form-select-sm" name="weekday" required>
                    @foreach ($weekdays as $day => $label)
                        <option value="{{ $day }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label mb-1">Period *</label>
                <input type="number" min="1" max="12" class="form-control form-control-sm" name="period_no" value="{{ old('period_no', $maxPeriod + 1) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Subject</label>
                <select class="form-select form-select-sm" name="subject_id">
                    <option value="">— Break / empty —</option>
                    @foreach ($subjects as $s)
                        <option value="{{ $s->id }}">{{ $s->code }} — {{ $s->name_en }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1">Teacher</label>
                <select class="form-select form-select-sm" name="employee_id">
                    <option value="">— None —</option>
                    @foreach ($employees as $e)
                        <option value="{{ $e->id }}">{{ $e->employee_no }} — {{ $e->user?->profile?->full_name_en ?? '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label mb-1">Room</label>
                <select class="form-select form-select-sm" name="room_id">
                    <option value="">—</option>
                    @foreach ($rooms as $r)
                        <option value="{{ $r->id }}">{{ $r->room_no }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label mb-1">From</label>
                <input type="time" class="form-control form-control-sm" name="starts_at">
            </div>
            <div class="col-md-1">
                <label class="form-label mb-1">To</label>
                <input type="time" class="form-control form-control-sm" name="ends_at">
            </div>
            <div class="col-md-1">
                <button class="btn btn-sm btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
