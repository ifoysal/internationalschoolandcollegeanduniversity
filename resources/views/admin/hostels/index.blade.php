@extends('layouts.app')

@section('title', 'Hostels — '.config('app.name'))

@section('content')
@php
    $canManage = auth()->user()->hasPermission('hostel.manage');
    $canAllocate = auth()->user()->hasPermission('hostel.allocate');
    $canServices = auth()->user()->hasPermission('hostel.services');
@endphp
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Hostels</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.hostel-allocations.index') }}" class="btn btn-outline-secondary btn-sm">Allocations</a>
        @if($canServices)
            <a href="{{ route('admin.hostel-ops.visitors') }}" class="btn btn-outline-secondary btn-sm">Visitors</a>
            <a href="{{ route('admin.hostel-ops.attendance') }}" class="btn btn-outline-secondary btn-sm">Attendance</a>
            <a href="{{ route('admin.hostel-ops.complaints') }}" class="btn btn-outline-secondary btn-sm">Complaints</a>
        @endif
        @if($canManage)
            <a href="{{ route('admin.hostels.create') }}" class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New hostel</a>
        @endif
    </div>
</div>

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
                <tr><th>Code</th><th>Name</th><th>Type</th><th>Campus</th><th>Warden</th><th>Beds (occupied)</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($hostels as $h)
                    @php
                        $beds = $h->buildings->flatMap->rooms->flatMap->beds;
                        $occupied = $beds->filter(fn ($b) => $b->activeAllocation)->count();
                    @endphp
                    <tr>
                        <td><code>{{ $h->code }}</code></td>
                        <td class="fw-semibold">{{ $h->name_en }} @if($h->name_bn)<span class="text-muted small">({{ $h->name_bn }})</span>@endif</td>
                        <td>{{ ucfirst($h->type) }}</td>
                        <td>{{ $h->campus?->name_en ?? '—' }}</td>
                        <td>{{ $h->warden_name ?? '—' }} @if($h->warden_phone)<span class="text-muted small">{{ $h->warden_phone }}</span>@endif</td>
                        <td>{{ $beds->count() }} ({{ $occupied }})</td>
                        <td><span class="badge {{ $h->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($h->status) }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('admin.hostels.show', $h) }}" class="btn btn-sm btn-outline-primary">Manage</a>
                            @if($canManage)
                                <a href="{{ route('admin.hostels.edit', $h) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No hostels.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($hostels->hasPages())
        <div class="card-body border-top">{{ $hostels->links() }}</div>
    @endif
</div>
@endsection
