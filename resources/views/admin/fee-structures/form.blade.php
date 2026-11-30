@extends('layouts.app')

@section('title', ($structure ? 'Edit' : 'New').' fee structure — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card erp-card">
            <div class="card-header"><h1 class="h5 mb-0">{{ $structure ? 'Edit fee structure' : 'New fee structure' }}</h1></div>
            <div class="card-body">
                <form method="POST" action="{{ $structure ? route('admin.fee-structures.update', $structure) : route('admin.fee-structures.store') }}">
                    @csrf
                    @if ($structure) @method('PUT') @endif
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Campus *</label>
                            <select name="campus_id" class="form-select" required>
                                <option value="">Select…</option>
                                @foreach ($campuses as $c)
                                    <option value="{{ $c->id }}" @selected(old('campus_id', $structure?->campus_id) === $c->id)>{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Academic year *</label>
                            <select name="academic_year_id" class="form-select" required>
                                <option value="">Select…</option>
                                @foreach ($academicYears as $y)
                                    <option value="{{ $y->id }}" @selected(old('academic_year_id', $structure?->academic_year_id) === $y->id)>{{ $y->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Name *</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $structure?->name) }}" required maxlength="160">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Program (optional)</label>
                            <select name="program_id" class="form-select">
                                <option value="">Any</option>
                                @foreach ($programs as $p)
                                    <option value="{{ $p->id }}" data-campus="{{ $p->campus_id }}" @selected(old('program_id', $structure?->program_id) === $p->id)>{{ $p->name_en }} ({{ $p->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Class (optional)</label>
                            <select name="class_id" class="form-select">
                                <option value="">Any</option>
                                @foreach ($classes as $c)
                                    <option value="{{ $c->id }}" data-campus="{{ $c->campus_id }}" @selected(old('class_id', $structure?->class_id) === $c->id)>{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select name="status" class="form-select" required>
                                @foreach (['draft' => 'Draft', 'active' => 'Active', 'closed' => 'Closed'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $structure?->status ?? 'draft') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <h2 class="h6 mb-2">Fee items <span class="text-muted fw-normal">(amounts in BDT)</span></h2>
                    <div id="items">
                        @php $oldItems = old('items', $structure?->items?->map(fn ($i) => ['fee_type_id' => $i->fee_type_id, 'amount' => \App\Support\Money::fromPoisha($i->amount_poisha), 'frequency' => $i->frequency, 'due_day' => $i->due_day])->all() ?? []); @endphp
                        @foreach ($oldItems as $idx => $item)
                            <div class="row g-2 mb-2 item-row align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label mb-1">Fee type</label>
                                    <select name="items[{{ $idx }}][fee_type_id]" class="form-select">
                                        <option value="">Select…</option>
                                        @foreach ($feeTypes as $t)
                                            <option value="{{ $t->id }}" @selected(($item['fee_type_id'] ?? null) === $t->id)>{{ $t->code }} — {{ $t->name_en }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label mb-1">Amount (৳)</label>
                                    <input type="number" step="0.01" min="0" name="items[{{ $idx }}][amount]" class="form-control" value="{{ $item['amount'] ?? '' }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label mb-1">Frequency</label>
                                    <select name="items[{{ $idx }}][frequency]" class="form-select">
                                        @foreach (['one_time' => 'One-time', 'monthly' => 'Monthly', 'term' => 'Per term'] as $v => $l)
                                            <option value="{{ $v }}" @selected(($item['frequency'] ?? 'one_time') === $v)>{{ $l }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label mb-1">Due day</label>
                                    <input type="number" min="1" max="31" name="items[{{ $idx }}][due_day]" class="form-control" value="{{ $item['due_day'] ?? '' }}">
                                </div>
                                <div class="col-md-2"><button type="button" class="btn btn-outline-danger btn-sm" onclick="this.closest('.item-row').remove()">Remove</button></div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mb-3" onclick="addItem()">Add item</button>

                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save</button>
                        <a href="{{ route('admin.fee-structures.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<template id="item-template">
    <div class="row g-2 mb-2 item-row align-items-end">
        <div class="col-md-4">
            <label class="form-label mb-1">Fee type</label>
            <select name="items[IDX][fee_type_id]" class="form-select">
                <option value="">Select…</option>
                @foreach ($feeTypes as $t)
                    <option value="{{ $t->id }}">{{ $t->code }} — {{ $t->name_en }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label mb-1">Amount (৳)</label>
            <input type="number" step="0.01" min="0" name="items[IDX][amount]" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label mb-1">Frequency</label>
            <select name="items[IDX][frequency]" class="form-select">
                <option value="one_time">One-time</option>
                <option value="monthly">Monthly</option>
                <option value="term">Per term</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label mb-1">Due day</label>
            <input type="number" min="1" max="31" name="items[IDX][due_day]" class="form-control">
        </div>
        <div class="col-md-2"><button type="button" class="btn btn-outline-danger btn-sm" onclick="this.closest('.item-row').remove()">Remove</button></div>
    </div>
</template>

<script>
let itemIdx = {{ count($oldItems) }};
function addItem() {
    const tpl = document.getElementById('item-template');
    const html = tpl.innerHTML.replaceAll('IDX', itemIdx++);
    document.getElementById('items').insertAdjacentHTML('beforeend', html);
}
</script>
@endsection
