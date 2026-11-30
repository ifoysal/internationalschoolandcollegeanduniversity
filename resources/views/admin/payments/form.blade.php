@extends('layouts.app')

@section('title', 'Record payment — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-header"><h1 class="h5 mb-0">Record payment</h1></div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif
                <form method="POST" action="{{ route('admin.payments.store') }}">
                    @csrf
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Campus *</label>
                            <select name="campus_id" id="campus_id" class="form-select" required>
                                <option value="">Select…</option>
                                @foreach ($campuses as $c)
                                    <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Method *</label>
                            <select name="method_id" class="form-select" required>
                                @foreach ($methods as $m)
                                    <option value="{{ $m->id }}">{{ $m->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Amount (৳) *</label>
                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Payer name</label>
                            <input type="text" name="payer_name" class="form-control" maxlength="160">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Received at</label>
                            <input type="datetime-local" name="received_at" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Idempotency key</label>
                            <input type="text" name="idempotency_key" class="form-control" maxlength="80" placeholder="optional">
                        </div>
                    </div>

                    <h2 class="h6 mb-2">Allocate to invoices <span class="text-muted fw-normal">(leave empty to auto-allocate oldest-first; remainder held as advance)</span></h2>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle">
                            <thead><tr><th></th><th>Invoice</th><th>Student</th><th>Balance</th><th style="width:160px">Amount (৳)</th></tr></thead>
                            <tbody>
                                @foreach ($openInvoices as $inv)
                                    <tr>
                                        <td><input type="checkbox" class="form-check-input alloc-check" data-invoice="{{ $inv->id }}"></td>
                                        <td><code>{{ $inv->invoice_no }}</code></td>
                                        <td>{{ $inv->student?->profile?->name_en }} ({{ $inv->campus?->name_en }})</td>
                                        <td>৳{{ number_format($inv->balance_poisha / 100, 2) }}</td>
                                        <td><input type="number" step="0.01" min="0" class="form-control form-control-sm alloc-amount" data-invoice="{{ $inv->id }}" disabled></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Record payment</button>
                        <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Mirror checked allocations into hidden inputs named allocations[i][invoice_id]/[amount].
document.querySelectorAll('.alloc-check').forEach(cb => {
    cb.addEventListener('change', () => {
        document.querySelector(`.alloc-amount[data-invoice="${cb.dataset.invoice}"]`).disabled = !cb.checked;
    });
});
document.querySelector('form').addEventListener('submit', function () {
    let i = 0;
    document.querySelectorAll('.alloc-check:checked').forEach(cb => {
        const amt = document.querySelector(`.alloc-amount[data-invoice="${cb.dataset.invoice}"]`);
        const hid1 = document.createElement('input'); hid1.type = 'hidden';
        hid1.name = `allocations[${i}][invoice_id]`; hid1.value = cb.dataset.invoice;
        const hid2 = document.createElement('input'); hid2.type = 'hidden';
        hid2.name = `allocations[${i}][amount]`; hid2.value = amt.value || '';
        this.appendChild(hid1); this.appendChild(hid2);
        i++;
    });
});
</script>
@endsection
