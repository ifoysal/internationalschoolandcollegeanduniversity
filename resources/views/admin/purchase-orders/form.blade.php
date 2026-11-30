@extends('layouts.app')

@section('title', ($order ? $order->po_no : 'New Purchase Order').' — '.config('app.name'))
@section('page_heading', $order ? $order->po_no : 'New Purchase Order')

@section('content')
@php
    $canPurchase = auth()->user()->hasPermission('inventory.purchase');
    $editable = ! $order || ($order->status === 'draft' && $canPurchase);
    $receivable = $order && in_array($order->status, ['sent', 'partial']) && $canPurchase;
    $statusBadge = $order ? ['draft' => 'secondary', 'sent' => 'primary', 'partial' => 'warning', 'received' => 'success', 'cancelled' => 'danger'][$order->status] ?? 'secondary' : null;
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="{{ route('admin.purchase-orders.index') }}" class="small text-muted text-decoration-none">&larr; Purchase Orders</a>
        <h1 class="h4 mb-1 mt-1">
            {{ $order ? $order->po_no : 'New Purchase Order' }}
            @if ($order)<span class="badge bg-{{ $statusBadge }} ms-2">{{ ucfirst($order->status) }}</span>@endif
        </h1>
        @if ($order)
            <div class="text-muted small">
                {{ $order->supplier?->name }} · {{ $order->order_date?->format('d M Y') }}
                @if ($order->request) · from {{ $order->request->pr_no }}@endif
            </div>
        @endif
    </div>
    <div class="d-flex gap-2">
        @if ($order && $canPurchase)
            @if ($order->status === 'draft')
                <form method="POST" action="{{ route('admin.purchase-orders.send', $order) }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-primary">Mark as sent</button>
                </form>
                <form method="POST" action="{{ route('admin.purchase-orders.destroy', $order) }}" onsubmit="return confirm('Delete this draft order?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
            @endif
        @endif
    </div>
</div>

@if ($order && $order->receipts->isNotEmpty())
<div class="card erp-card mb-4">
    <div class="card-header bg-transparent fw-semibold">Goods receipts</div>
    <ul class="list-group list-group-flush">
        @foreach ($order->receipts as $gr)
            <li class="list-group-item d-flex justify-content-between small">
                <span>{{ $gr->received_on?->format('d M Y') }} — {{ count($gr->lines ?? []) }} line(s){{ $gr->notes ? ' · '.$gr->notes : '' }}</span>
                <span class="text-muted">by {{ $gr->receiver?->profile?->full_name_en ?? $gr->receiver?->email ?? '—' }}</span>
            </li>
        @endforeach
    </ul>
</div>
@endif

<div class="row g-4">
    <div class="{{ $receivable ? 'col-lg-7' : 'col-lg-8' }}">
        <div class="card erp-card">
            <div class="card-body p-4">
                @if ($editable)
                <form method="POST" action="{{ $order ? route('admin.purchase-orders.update', $order) : route('admin.purchase-orders.store') }}" id="po-form">
                    @csrf
                    @if ($order) @method('PUT') @endif
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Supplier *</label>
                            <select class="form-select" name="supplier_id" required>
                                <option value="">— Select supplier —</option>
                                @foreach ($suppliers as $s)
                                    <option value="{{ $s->id }}" @selected(old('supplier_id', $order?->supplier_id) === $s->id)>{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Campus</label>
                            <select class="form-select" name="campus_id">
                                <option value="">— Institution-wide —</option>
                                @foreach ($campuses as $c)
                                    <option value="{{ $c->id }}" @selected(old('campus_id', $order?->campus_id) === $c->id)>{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">From approved request</label>
                            <select class="form-select" name="purchase_request_id" @disabled($order)>
                                <option value="">— None —</option>
                                @foreach ($approvedRequests as $pr)
                                    <option value="{{ $pr->id }}" @selected(old('purchase_request_id', $order?->purchase_request_id ?? $selectedRequestId) === $pr->id)>{{ $pr->pr_no }} — {{ $pr->campus?->name_en ?? 'Institution' }}</option>
                                @endforeach
                            </select>
                            @if ($order?->request)<input type="hidden" name="purchase_request_id" value="{{ $order->purchase_request_id }}">@endif
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Order date *</label>
                            <input type="date" class="form-control" name="order_date" value="{{ old('order_date', $order?->order_date?->toDateString() ?? now()->toDateString()) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Expected on</label>
                            <input type="date" class="form-control" name="expected_on" value="{{ old('expected_on', $order?->expected_on?->toDateString()) }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes" rows="2" maxlength="2000">{{ old('notes', $order?->notes) }}</textarea>
                    </div>

                    <label class="form-label">Items</label>
                    <div class="table-responsive">
                        <table class="table align-middle" id="po-items">
                            <thead>
                                <tr><th style="width:22%">Inventory item</th><th>Description *</th><th style="width:10%">Qty *</th><th style="width:14%">Unit price (BDT) *</th><th style="width:4%"></th></tr>
                            </thead>
                            <tbody>
                                @php $lines = $order ? $order->items : collect([null]); @endphp
                                @foreach ($lines as $i => $line)
                                <tr class="po-line">
                                    <td>
                                        <select class="form-select form-select-sm" name="items[{{ $i }}][inventory_item_id]">
                                            <option value="">— Other —</option>
                                            @foreach ($items as $inv)
                                                <option value="{{ $inv->id }}" @selected(old("items.$i.inventory_item_id", $line?->inventory_item_id) === $inv->id)>{{ $inv->item_no }} — {{ $inv->name_en }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input type="text" class="form-control form-control-sm" name="items[{{ $i }}][description]" value="{{ old("items.$i.description", $line?->description) }}" required maxlength="191"></td>
                                    <td><input type="number" class="form-control form-control-sm" name="items[{{ $i }}][qty]" value="{{ old("items.$i.qty", $line?->qty) }}" min="0.01" step="any" required></td>
                                    <td><input type="number" class="form-control form-control-sm" name="items[{{ $i }}][unit_price]" value="{{ old("items.$i.unit_price", $line ? \App\Support\Money::fromPoisha($line->unit_poisha) : '') }}" min="0" step="0.01" required></td>
                                    <td><button type="button" class="btn btn-sm btn-outline-danger po-remove">&times;</button></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="po-add">+ Add line</button>
                    <div>
                        <button class="btn btn-primary btn-sm" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ $order ? 'Save changes' : 'Create PO' }}</button>
                        <a href="{{ route('admin.purchase-orders.index') }}" class="btn btn-outline-secondary btn-sm">Cancel</a>
                    </div>
                </form>
                @else
                    <h2 class="h6 mb-3">Items</h2>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Description</th><th>Item</th><th class="text-end">Qty</th><th class="text-end">Unit</th><th class="text-end">Total</th></tr></thead>
                            <tbody>
                                @foreach ($order->items as $line)
                                    <tr>
                                        <td>{{ $line->description }}</td>
                                        <td class="small text-muted">{{ $line->inventoryItem?->item_no ?? '—' }}</td>
                                        <td class="text-end">{{ rtrim(rtrim(number_format((float) $line->qty, 2), '0'), '.') }}</td>
                                        <td class="text-end">{{ \App\Support\Money::format($line->unit_poisha) }}</td>
                                        <td class="text-end fw-semibold">{{ \App\Support\Money::format($line->total_poisha) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr><td colspan="4" class="text-end fw-semibold">Total</td><td class="text-end fw-bold">{{ \App\Support\Money::format($order->total_poisha) }}</td></tr>
                            </tfoot>
                        </table>
                    </div>
                    @if ($order->notes)<p class="small text-muted mt-3 mb-0">{{ $order->notes }}</p>@endif
                @endif
            </div>
        </div>
    </div>

    @if ($receivable)
    <div class="col-lg-5">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Receive goods</h2>
                <form method="POST" action="{{ route('admin.purchase-orders.receive', $order) }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Received on *</label>
                        <input type="date" class="form-control" name="received_on" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="table-responsive mb-2">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Item</th><th class="text-end">Ordered</th><th class="text-end">Received</th><th class="text-end" style="width:7rem">Now</th></tr></thead>
                            <tbody>
                                @foreach ($order->items as $line)
                                    @php $remaining = (float) $line->qty - (float) $line->received_qty; @endphp
                                    <tr>
                                        <td class="small">{{ \Illuminate\Support\Str::limit($line->description, 40) }}</td>
                                        <td class="text-end small">{{ rtrim(rtrim(number_format((float) $line->qty, 2), '0'), '.') }}</td>
                                        <td class="text-end small">{{ rtrim(rtrim(number_format((float) $line->received_qty, 2), '0'), '.') }}</td>
                                        <td><input type="number" class="form-control form-control-sm text-end" name="qty[{{ $line->id }}]" value="{{ $remaining > 0 ? $remaining : '' }}" min="0" max="{{ $remaining }}" step="any" {{ $remaining <= 0 ? 'disabled' : '' }}></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <input type="text" class="form-control" name="notes" maxlength="1000">
                    </div>
                    <button class="btn btn-primary btn-sm" style="background:var(--erp-teal);border-color:var(--erp-teal)">Post receipt</button>
                    <div class="form-text">Leave a quantity blank to receive the full remaining amount. Linked inventory items update stock automatically.</div>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>

@if ($editable)
<script>
(function () {
    var tbody = document.querySelector('#po-items tbody');
    var add = document.getElementById('po-add');
    var i = {{ $lines->count() }};
    function bindRemove(btn) {
        btn.addEventListener('click', function () { btn.closest('tr').remove(); });
    }
    document.querySelectorAll('.po-remove').forEach(bindRemove);
    add.addEventListener('click', function () {
        var tr = document.createElement('tr');
        tr.className = 'po-line';
        tr.innerHTML =
            '<td><select class="form-select form-select-sm" name="items[' + i + '][inventory_item_id]"><option value="">— Other —</option>' +
            @json($items->map(fn ($inv) => '<option value="'.$inv->id.'">'.$inv->item_no.' — '.$inv->name_en.'</option>')->implode('')) +
            '</select></td>' +
            '<td><input type="text" class="form-control form-control-sm" name="items[' + i + '][description]" required maxlength="191"></td>' +
            '<td><input type="number" class="form-control form-control-sm" name="items[' + i + '][qty]" min="0.01" step="any" required></td>' +
            '<td><input type="number" class="form-control form-control-sm" name="items[' + i + '][unit_price]" min="0" step="0.01" required></td>' +
            '<td><button type="button" class="btn btn-sm btn-outline-danger po-remove">&times;</button></td>';
        tbody.appendChild(tr);
        bindRemove(tr.querySelector('.po-remove'));
        i++;
    });
})();
</script>
@endif
@endsection
