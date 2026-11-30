@extends('layouts.app')

@section('title', 'Purchase Requests — '.config('app.name'))
@section('page_heading', 'Purchase Requests')

@section('content')
@php $canPurchase = auth()->user()->hasPermission('inventory.purchase'); @endphp
<div class="row">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h4 mb-0">Purchase Requests</h1>
        </div>

        <div class="card erp-card mb-3">
            <div class="card-body py-2">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Status</label>
                        <select class="form-select form-select-sm" name="status">
                            <option value="">All</option>
                            @foreach (['submitted' => 'Submitted', 'approved' => 'Approved', 'rejected' => 'Rejected', 'converted' => 'Converted'] as $v => $l)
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
                        <tr><th>PR #</th><th>Campus</th><th>Items</th><th>Purpose</th><th>Requested by</th><th>Status</th><th>Date</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($requests as $pr)
                            <tr>
                                <td class="fw-semibold"><code>{{ $pr->pr_no }}</code></td>
                                <td>{{ $pr->campus?->name_en ?? '—' }}</td>
                                <td>
                                    @foreach (array_slice($pr->items ?? [], 0, 3) as $item)
                                        <div class="small">{{ $item['description'] ?? '' }} × {{ $item['qty'] ?? '' }} {{ $item['unit'] ?? '' }}</div>
                                    @endforeach
                                    @if (count($pr->items ?? []) > 3)<div class="small text-muted">+{{ count($pr->items) - 3 }} more</div>@endif
                                </td>
                                <td class="small text-muted" style="max-width:14rem">{{ \Illuminate\Support\Str::limit($pr->purpose, 80) ?: '—' }}</td>
                                <td>{{ $pr->requester?->profile?->full_name_en ?? $pr->requester?->email ?? '—' }}</td>
                                <td><span class="badge bg-{{ $pr->status === 'approved' ? 'success' : ($pr->status === 'rejected' ? 'danger' : ($pr->status === 'converted' ? 'info' : 'warning')) }}">{{ ucfirst($pr->status) }}</span></td>
                                <td class="small text-muted">{{ $pr->created_at->format('d M Y') }}</td>
                                <td class="text-end">
                                    @if ($canPurchase && $pr->status === 'submitted')
                                        <form method="POST" action="{{ route('admin.purchase-requests.decide', $pr) }}" class="d-inline-flex gap-1">
                                            @csrf
                                            <input type="hidden" name="decision" value="approved">
                                            <button class="btn btn-sm btn-outline-success">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.purchase-requests.decide', $pr) }}" class="d-inline-flex gap-1" onsubmit="return confirm('Reject this request?')">
                                            @csrf
                                            <input type="hidden" name="decision" value="rejected">
                                            <button class="btn btn-sm btn-outline-danger">Reject</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No purchase requests.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($requests->hasPages())
                <div class="card-body border-top">{{ $requests->links() }}</div>
            @endif
        </div>
    </div>

    @if ($canPurchase)
    <div class="col-lg-4">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">New purchase request</h2>
                <form method="POST" action="{{ route('admin.purchase-requests.store') }}" id="pr-form">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Campus</label>
                        <select class="form-select" name="campus_id">
                            <option value="">— Institution-wide —</option>
                            @foreach ($campuses as $c)
                                <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Purpose</label>
                        <textarea class="form-control" name="purpose" rows="2" maxlength="2000"></textarea>
                    </div>
                    <label class="form-label">Items</label>
                    <div id="pr-items">
                        <div class="row g-1 mb-1 pr-item">
                            <div class="col-6"><input type="text" class="form-control form-control-sm" name="items[0][description]" placeholder="Description *" required maxlength="191"></div>
                            <div class="col-3"><input type="number" class="form-control form-control-sm" name="items[0][qty]" placeholder="Qty *" min="0.01" step="any" required></div>
                            <div class="col-3"><input type="text" class="form-control form-control-sm" name="items[0][unit]" placeholder="Unit" maxlength="30"></div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="pr-add">+ Add item</button>
                    <div><button class="btn btn-primary btn-sm" style="background:var(--erp-teal);border-color:var(--erp-teal)">Submit request</button></div>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>

@if ($canPurchase)
<script>
(function () {
    var wrap = document.getElementById('pr-items');
    var add = document.getElementById('pr-add');
    var i = 1;
    add.addEventListener('click', function () {
        var row = document.createElement('div');
        row.className = 'row g-1 mb-1 pr-item';
        row.innerHTML =
            '<div class="col-6"><input type="text" class="form-control form-control-sm" name="items[' + i + '][description]" placeholder="Description *" required maxlength="191"></div>' +
            '<div class="col-3"><input type="number" class="form-control form-control-sm" name="items[' + i + '][qty]" placeholder="Qty *" min="0.01" step="any" required></div>' +
            '<div class="col-2"><input type="text" class="form-control form-control-sm" name="items[' + i + '][unit]" placeholder="Unit" maxlength="30"></div>' +
            '<div class="col-1"><button type="button" class="btn btn-sm btn-outline-danger w-100 pr-remove">&times;</button></div>';
        wrap.appendChild(row);
        i++;
    });
    wrap.addEventListener('click', function (e) {
        if (e.target.classList.contains('pr-remove')) {
            e.target.closest('.pr-item').remove();
        }
    });
})();
</script>
@endif
@endsection
