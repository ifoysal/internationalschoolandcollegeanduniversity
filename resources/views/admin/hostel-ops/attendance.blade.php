@extends('layouts.app')

@section('title', 'Hostel attendance — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('hostel.services'); @endphp
<div class="row">
    <div class="col-12">
        <h1 class="h4 mb-4">Hostel — Night Attendance</h1>

        <div class="card erp-card mb-3">
            <div class="card-body py-2">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Date</label>
                        <input type="date" class="form-control form-control-sm" name="date" value="{{ $date }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Hostel</label>
                        <select class="form-select form-select-sm" name="hostel">
                            <option value="">All</option>
                            @foreach ($hostels as $h)
                                <option value="{{ $h->id }}" @selected(request('hostel') === $h->id)>{{ $h->code }} — {{ $h->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100">Filter</button></div>
                </form>
            </div>
        </div>

        <div class="card erp-card">
            <div class="card-body py-2 border-bottom d-flex justify-content-between align-items-center">
                <div class="small text-muted">{{ $allocations->count() }} resident(s) · {{ \Carbon\Carbon::parse($date)->format('d M Y') }}</div>
            </div>
            <form method="POST" action="{{ route('admin.hostel-ops.attendance.store') }}">
                @csrf
                <input type="hidden" name="att_date" value="{{ $date }}">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr><th>Student</th><th>Hostel / Room / Bed</th><th style="width:220px">Status</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($allocations as $a)
                                @php($record = $records->get($a->id))
                                <tr>
                                    <td class="fw-semibold">{{ $a->student?->user?->profile?->full_name_en ?? $a->student?->student_no ?? '—' }}</td>
                                    <td>{{ $a->bed?->room?->building?->hostel?->name_en }} / {{ $a->bed?->room?->room_no }} / {{ $a->bed?->bed_no }}</td>
                                    <td>
                                        @if ($canManage)
                                            <select class="form-select form-select-sm" name="records[{{ $a->id }}]">
                                                @foreach (['present' => 'Present', 'absent' => 'Absent', 'leave' => 'On leave', 'outing' => 'Outing'] as $v => $l)
                                                    <option value="{{ $v }}" @selected(($record?->status ?? 'present') === $v)>{{ $l }}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            <span class="badge bg-{{ ($record?->status ?? 'present') === 'present' ? 'success' : 'secondary' }}">{{ ucfirst($record?->status ?? 'present') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">No active residents found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($canManage && $allocations->isNotEmpty())
                    <div class="card-body border-top">
                        <button class="btn btn-primary btn-sm" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save attendance</button>
                    </div>
                @endif
            </form>
        </div>
    </div>
</div>
@endsection
