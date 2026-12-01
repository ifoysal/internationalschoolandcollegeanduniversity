@extends('layouts.app')

@section('title', 'Attendance corrections — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Attendance corrections</h1>
    </x-slot>
    <a href="{{ route('admin.attendance.index') }}" class="btn btn-outline-secondary">Back to attendance</a>
</x-page-header>

<div class="card erp-card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label mb-1">Status</label>
                <select class="form-select" name="status">
                    <option value="">All</option>
                    @foreach (['pending', 'approved', 'rejected'] as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Student</th><th>Section</th><th>Date</th><th>Old</th><th>New</th><th>Reason</th><th>Requested by</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($corrections as $c)
                    <tr>
                        <td>{{ $c->attendance?->enrollment?->student?->profile?->name_en ?? '—' }}</td>
                        <td>{{ $c->attendance?->session?->section?->class?->name_en }} / {{ $c->attendance?->session?->section?->name }}</td>
                        <td>{{ $c->attendance?->session?->session_date?->toDateString() }}</td>
                        <td><span class="badge bg-secondary">{{ ucfirst($c->old_status) }}</span></td>
                        <td><span class="badge bg-primary">{{ ucfirst($c->new_status) }}</span></td>
                        <td class="text-truncate" style="max-width:220px" title="{{ $c->reason }}">{{ $c->reason }}</td>
                        <td>{{ $c->requestedBy?->profile?->full_name_en ?? $c->requestedBy?->email ?? '—' }}</td>
                        <td><span class="badge {{ ['pending' => 'bg-warning text-dark', 'approved' => 'bg-success', 'rejected' => 'bg-danger'][$c->status] ?? 'bg-secondary' }}">{{ ucfirst($c->status) }}</span></td>
                        <td class="text-end">
                            @if($canApprove && $c->status === 'pending')
                                <form method="POST" action="{{ route('admin.attendance-corrections.decide', $c) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="decision" value="approved">
                                    <button class="btn btn-sm btn-success">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.attendance-corrections.decide', $c) }}" class="d-inline" onsubmit="return confirm('Reject this correction?')">
                                    @csrf
                                    <input type="hidden" name="decision" value="rejected">
                                    <button class="btn btn-sm btn-outline-danger">Reject</button>
                                </form>
                            @else
                                <a href="{{ route('admin.attendance.show', $c->attendance?->session_id) }}" class="btn btn-sm btn-outline-secondary">View</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-table-empty :colspan="9">
                        No correction requests found.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($corrections->hasPages())
        <div class="card-body border-top">{{ $corrections->links() }}</div>
    @endif
</div>
@endsection
