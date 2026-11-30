@extends('layouts.app')

@section('title', 'Hostel visitors — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('hostel.services'); @endphp
<div class="row">
    <div class="col-lg-8">
        <h1 class="h4 mb-4">Hostel — Visitor Log</h1>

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
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100">Filter</button></div>
                </form>
            </div>
        </div>

        <div class="card erp-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Visitor</th><th>Relation</th><th>Hostel</th><th>Resident</th><th>In</th><th>Out</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($visitors as $v)
                            <tr>
                                <td class="fw-semibold">{{ $v->visitor_name }}
                                    @if ($v->visitor_phone)<div class="text-muted small">{{ $v->visitor_phone }}</div>@endif
                                </td>
                                <td>{{ $v->relation ?? '—' }}</td>
                                <td>{{ $v->hostel?->name_en ?? '—' }}</td>
                                <td>{{ $v->allocation?->student?->user?->profile?->full_name_en ?? '—' }}</td>
                                <td>{{ $v->in_at?->format('d M Y H:i') }}</td>
                                <td>{{ $v->out_at?->format('d M Y H:i') ?? '—' }}</td>
                                <td><span class="badge bg-{{ $v->out_at ? 'secondary' : 'success' }}">{{ $v->out_at ? 'Checked out' : 'Inside' }}</span></td>
                                <td class="text-end">
                                    @if ($canManage && ! $v->out_at)
                                        <form method="POST" action="{{ route('admin.hostel-ops.visitors.checkout', $v) }}" class="d-inline" onsubmit="return confirm('Check out this visitor?')">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-secondary">Check out</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No visitors logged.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($visitors->hasPages())
                <div class="card-body border-top">{{ $visitors->links() }}</div>
            @endif
        </div>
    </div>

    @if ($canManage)
    <div class="col-lg-4">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Log visitor</h2>
                <form method="POST" action="{{ route('admin.hostel-ops.visitors.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Hostel *</label>
                        <select class="form-select" name="hostel_id" required>
                            <option value="">— Select hostel —</option>
                            @foreach ($hostels as $h)
                                <option value="{{ $h->id }}">{{ $h->code }} — {{ $h->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Resident (optional)</label>
                        <select class="form-select" name="hostel_allocation_id">
                            <option value="">— Not visiting a resident —</option>
                            @foreach ($activeAllocations as $a)
                                <option value="{{ $a->id }}">{{ $a->student?->user?->profile?->full_name_en ?? '—' }} — {{ $a->bed?->room?->building?->hostel?->name_en }} / {{ $a->bed?->room?->room_no }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Visitor name *</label>
                        <input type="text" class="form-control" name="visitor_name" required maxlength="120">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" name="visitor_phone" maxlength="30">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Relation</label>
                            <input type="text" class="form-control" name="relation" maxlength="60" placeholder="e.g. Father">
                        </div>
                    </div>
                    <button class="btn btn-primary btn-sm" style="background:var(--erp-teal);border-color:var(--erp-teal)">Log in</button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
