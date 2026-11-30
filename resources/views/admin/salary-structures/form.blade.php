@extends('layouts.app')

@section('title', ($structure ? 'Edit' : 'New').' salary structure — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card erp-card">
            <div class="card-header"><h1 class="h5 mb-0">{{ $structure ? 'Edit salary structure' : 'New salary structure' }}</h1></div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif
                <form method="POST" action="{{ $structure ? route('admin.salary-structures.update', $structure) : route('admin.salary-structures.store') }}">
                    @csrf
                    @if ($structure) @method('PUT') @endif
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label class="form-label">Campus</label>
                            <select name="campus_id" class="form-select">
                                <option value="">All campuses</option>
                                @foreach ($campuses as $c)
                                    <option value="{{ $c->id }}" @selected(old('campus_id', $structure?->campus_id) === $c->id)>{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Code *</label>
                            <input type="text" name="code" class="form-control" value="{{ old('code', $structure?->code) }}" required maxlength="40">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Name (EN) *</label>
                            <input type="text" name="name_en" class="form-control" value="{{ old('name_en', $structure?->name_en) }}" required maxlength="160">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Name (BN)</label>
                            <input type="text" name="name_bn" class="form-control" value="{{ old('name_bn', $structure?->name_bn) }}" maxlength="160">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="active" @selected(old('status', $structure?->status ?? 'active') === 'active')>Active</option>
                                <option value="inactive" @selected(old('status', $structure?->status) === 'inactive')>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <h2 class="h6 mb-2">Components</h2>
                    <div id="components">
                        @php
                            $oldComponents = old('components', $structure?->components?->map(fn ($c) => [
                                'code' => $c->code, 'name_en' => $c->name_en, 'type' => $c->type,
                                'calc_method' => $c->calc_method,
                                'amount' => $c->amount_poisha !== null ? $c->amount_poisha / 100 : '',
                                'percent' => $c->percent_bp !== null ? $c->percent_bp / 100 : '',
                                'is_taxable' => $c->is_taxable,
                            ])->all() ?? []);
                        @endphp
                        @foreach ($oldComponents as $idx => $comp)
                            <div class="row g-2 mb-2 component-row align-items-end">
                                <div class="col-md-2"><input type="text" name="components[{{ $idx }}][code]" class="form-control" placeholder="Code *" value="{{ $comp['code'] ?? '' }}" required></div>
                                <div class="col-md-3"><input type="text" name="components[{{ $idx }}][name_en]" class="form-control" placeholder="Name *" value="{{ $comp['name_en'] ?? '' }}" required></div>
                                <div class="col-md-2">
                                    <select name="components[{{ $idx }}][type]" class="form-select">
                                        <option value="earning" @selected(($comp['type'] ?? 'earning') === 'earning')>Earning</option>
                                        <option value="deduction" @selected(($comp['type'] ?? '') === 'deduction')>Deduction</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <select name="components[{{ $idx }}][calc_method]" class="form-select">
                                        <option value="fixed" @selected(($comp['calc_method'] ?? 'fixed') === 'fixed')>Fixed ৳</option>
                                        <option value="percent_of_basic" @selected(($comp['calc_method'] ?? '') === 'percent_of_basic')>% of basic</option>
                                    </select>
                                </div>
                                <div class="col-md-2"><input type="number" step="0.01" name="components[{{ $idx }}][amount]" class="form-control" placeholder="৳" value="{{ $comp['amount'] ?? '' }}"></div>
                                <div class="col-md-1"><input type="number" step="0.01" name="components[{{ $idx }}][percent]" class="form-control" placeholder="%" value="{{ $comp['percent'] ?? '' }}"></div>
                                <div class="col-12 d-flex gap-3 align-items-center">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="components[{{ $idx }}][is_taxable]" value="1" id="tax-{{ $idx }}" @checked($comp['is_taxable'] ?? true)>
                                        <label class="form-check-label" for="tax-{{ $idx }}">Taxable</label>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.component-row').remove()">Remove</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mb-3" onclick="addComponent()">Add component</button>

                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save</button>
                        <a href="{{ route('admin.salary-structures.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<template id="component-template">
    <div class="row g-2 mb-2 component-row align-items-end">
        <div class="col-md-2"><input type="text" name="components[IDX][code]" class="form-control" placeholder="Code *" required></div>
        <div class="col-md-3"><input type="text" name="components[IDX][name_en]" class="form-control" placeholder="Name *" required></div>
        <div class="col-md-2">
            <select name="components[IDX][type]" class="form-select">
                <option value="earning">Earning</option>
                <option value="deduction">Deduction</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="components[IDX][calc_method]" class="form-select">
                <option value="fixed">Fixed ৳</option>
                <option value="percent_of_basic">% of basic</option>
            </select>
        </div>
        <div class="col-md-2"><input type="number" step="0.01" name="components[IDX][amount]" class="form-control" placeholder="৳"></div>
        <div class="col-md-1"><input type="number" step="0.01" name="components[IDX][percent]" class="form-control" placeholder="%"></div>
        <div class="col-12 d-flex gap-3 align-items-center">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="components[IDX][is_taxable]" value="1" id="tax-IDX" checked>
                <label class="form-check-label" for="tax-IDX">Taxable</label>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.component-row').remove()">Remove</button>
        </div>
    </div>
</template>

<script>
let compIdx = {{ count($oldComponents) }};
function addComponent() {
    const tpl = document.getElementById('component-template');
    document.getElementById('components').insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('IDX', compIdx++));
}
</script>
@endsection
