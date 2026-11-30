@extends('layouts.app')

@section('title', 'Hostel Allocations — '.config('app.name'))
@section('page_heading', 'Hostel Allocations')

@section('content')
@php
    $canAllocate = auth()->user()->hasPermission('hostel.allocate');
    $canView = auth()->user()->hasPermission('hostel.view');
@endphp
<div class="row">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h4 mb-0">Hostel — Bed Allocations</h1>
            <a href="{{ route('admin.hostels.index') }}" class="btn btn-sm btn-outline-secondary">Hostels</a>
        </div>

        <div class="card erp-card mb-3">
            <div class="card-body py-2">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Hostel</label>
                        <select class="form-select form-select-sm" name="hostel">
                            <option value="">All</option>
                            @foreach ($hostels as $h)
                                <option value="{{ $h->id }}" @selected(request('hostel') === $h->id)>{{ $h->code }} — {{ $h->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Status</label>
                        <select class="form-select form-select-sm" name="status">
                            <option value="">All</option>
                            @foreach (['active' => 'Active', 'vacated' => 'Vacated'] as $v => $l)
                                <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100">Filter</button></div>
                </form>
            </div>
        </div>

        <div class="card erp-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Student</th><th>Hostel / Room / Bed</th><th>Allocated</th><th>Ends</th><th>Fee/mo</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($allocations as $a)
                            <tr>
                                <td class="fw-semibold">{{ $a->student?->user?->profile?->full_name_en ?? $a->student?->student_no ?? '—' }}</td>
                                <td>
                                    {{ $a->hostel?->name_en ?? '—' }}
                                    <span class="text-muted small">/ {{ $a->bed?->room?->room_no ?? '—' }} / Bed {{ $a->bed?->bed_no ?? '—' }}</span>
                                </td>
                                <td>{{ $a->allocated_on?->format('d M Y') }}</td>
                                <td>{{ $a->ends_on?->format('d M Y') ?? '—' }}</td>
                                <td>{{ $a->monthly_fee_poisha ? \App\Support\Money::format($a->monthly_fee_poisha) : '—' }}</td>
                                <td><span class="badge bg-{{ $a->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($a->status) }}</span></td>
                                <td class="text-end">
                                    @if ($canAllocate && $a->status === 'active')
                                        <form method="POST" action="{{ route('admin.hostel-allocations.update', $a) }}" class="d-inline-flex gap-1">
                                            @csrf @method('PUT')
                                            <input type="date" name="ends_on" class="form-control form-control-sm" style="width:auto" title="End date">
                                            <button class="btn btn-sm btn-outline-secondary" title="Set end date">End</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.hostel-allocations.destroy', $a) }}" class="d-inline" onsubmit="return confirm('Vacate this bed?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Vacate</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No allocations found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($allocations->hasPages())
                <div class="card-body border-top">{{ $allocations->links() }}</div>
            @endif
        </div>
    </div>

    @if ($canAllocate)
    <div class="col-lg-4">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">New allocation</h2>
                <form method="POST" action="{{ route('admin.hostel-allocations.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Student *</label>
                        <select class="form-select" name="student_id" required>
                            <option value="">— Select student —</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}">{{ $student->student_no }} — {{ $student->user?->profile?->full_name_en ?? '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Bed *</label>
                        <select class="form-select" name="hostel_bed_id" required>
                            <option value="">— Select available bed —</option>
                            @foreach ($beds as $bedId => $label)
                                <option value="{{ $bedId }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @if ($beds->isEmpty())
                            <div class="form-text text-warning">No beds available — add beds from the hostel page.</div>
                        @endif
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label">Allocated on *</label>
                            <input type="date" class="form-control" name="allocated_on" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Monthly fee (BDT)</label>
                            <input type="number" class="form-control" name="monthly_fee" min="0" step="0.01">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <input type="text" class="form-control" name="notes" maxlength="500">
                    </div>
                    <button class="btn btn-primary btn-sm" style="background:var(--erp-teal);border-color:var(--erp-teal)">Allocate bed</button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
