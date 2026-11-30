@php $s = $scholarship ?? null; @endphp
<div class="mb-2"><label class="form-label">Name (EN) *</label>
    <input type="text" name="name_en" class="form-control" value="{{ old('name_en', $s?->name_en) }}" required maxlength="160"></div>
<div class="mb-2"><label class="form-label">Name (BN)</label>
    <input type="text" name="name_bn" class="form-control" value="{{ old('name_bn', $s?->name_bn) }}" maxlength="160"></div>
<div class="row g-2 mb-2">
    <div class="col-6">
        <label class="form-label">Campus</label>
        <select name="campus_id" class="form-select">
            <option value="">All campuses</option>
            @foreach ($campuses as $c)
                <option value="{{ $c->id }}" @selected(old('campus_id', $s?->campus_id) === $c->id)>{{ $c->name_en }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6">
        <label class="form-label">Criteria *</label>
        <select name="criteria" class="form-select" required>
            @foreach (['merit' => 'Merit', 'need' => 'Need-based', 'sports' => 'Sports', 'staff_child' => 'Staff child', 'other' => 'Other'] as $v => $l)
                <option value="{{ $v }}" @selected(old('criteria', $s?->criteria ?? 'merit') === $v)>{{ $l }}</option>
            @endforeach
        </select>
    </div>
</div>
<div class="row g-2 mb-2">
    <div class="col-4">
        <label class="form-label">Percent %</label>
        <input type="number" step="0.01" min="0" max="100" name="percent" class="form-control" value="{{ old('percent', $s?->percent_bp !== null ? $s->percent_bp / 100 : '') }}">
    </div>
    <div class="col-4">
        <label class="form-label">Or amount (৳)</label>
        <input type="number" step="0.01" min="0" name="amount" class="form-control" value="{{ old('amount', $s?->amount_poisha !== null ? $s->amount_poisha / 100 : '') }}">
    </div>
    <div class="col-4">
        <label class="form-label">Fee type</label>
        <select name="fee_type_id" class="form-select">
            <option value="">Any</option>
            @foreach ($feeTypes as $t)
                <option value="{{ $t->id }}" @selected(old('fee_type_id', $s?->fee_type_id) === $t->id)>{{ $t->code }}</option>
            @endforeach
        </select>
    </div>
</div>
<div>
    <label class="form-label">Status</label>
    <select name="status" class="form-select">
        <option value="active" @selected(old('status', $s?->status ?? 'active') === 'active')>Active</option>
        <option value="inactive" @selected(old('status', $s?->status) === 'inactive')>Inactive</option>
    </select>
</div>
