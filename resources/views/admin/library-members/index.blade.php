@extends('layouts.app')

@section('title', 'Library Members — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Library — Members</h1>
    @if(auth()->user()->hasPermission('library.manage'))
        <a href="{{ route('admin.library-members.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New membership</a>
    @endif
</div>

<div class="card erp-card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Membership no.</label>
                <input type="text" class="form-control form-control-sm" name="q" value="{{ request('q') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Branch</label>
                <select class="form-select form-select-sm" name="branch">
                    <option value="">All</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(request('branch') === $branch->id)>{{ $branch->name_en }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Status</label>
                <select class="form-select form-select-sm" name="status">
                    <option value="">All</option>
                    @foreach (['active' => 'Active', 'suspended' => 'Suspended', 'expired' => 'Expired'] as $v => $l)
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
                <tr><th>Member</th><th>Type</th><th>Membership no.</th><th>Branch</th><th>Valid until</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($memberships as $m)
                    <tr>
                        <td class="fw-semibold">{{ $m->displayName() }}</td>
                        <td><span class="badge bg-secondary">{{ $m->member_type }}</span></td>
                        <td>{{ $m->membership_no }}</td>
                        <td>{{ $m->branch?->name_en }}</td>
                        <td>{{ $m->expires_on?->format('d M Y') ?? '—' }}</td>
                        <td><span class="badge bg-{{ $m->status === 'active' ? 'success' : ($m->status === 'suspended' ? 'warning' : 'secondary') }}">{{ $m->status }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('library.manage'))
                                <a href="{{ route('admin.library-members.edit', $m) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No memberships found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($memberships->hasPages())
        <div class="card-body border-top">{{ $memberships->links() }}</div>
    @endif
</div>
@endsection
