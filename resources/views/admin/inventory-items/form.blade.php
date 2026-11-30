@extends('layouts.app')

@section('title', ($item ? 'Edit' : 'New').' inventory item — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $item ? 'Edit item' : 'New inventory item' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $item ? route('admin.inventory-items.update', $item) : route('admin.inventory-items.store') }}">
                    @csrf
                    @if ($item) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Item no. *</label>
                            <input type="text" class="form-control" name="item_no" value="{{ old('item_no', $item?->item_no) }}" required maxlength="40">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Category</label>
                            <input type="text" class="form-control" name="category" value="{{ old('category', $item?->category) }}" maxlength="80" list="item-categories">
                            <datalist id="item-categories">
                                @foreach (\App\Models\InventoryItem::whereNotNull('category')->distinct()->pluck('category') as $cat)
                                    <option value="{{ $cat }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Unit *</label>
                            <input type="text" class="form-control" name="unit" value="{{ old('unit', $item?->unit ?? 'pcs') }}" required maxlength="30">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (English) *</label>
                            <input type="text" class="form-control" name="name_en" value="{{ old('name_en', $item?->name_en) }}" required maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (Bangla)</label>
                            <input type="text" class="form-control" name="name_bn" value="{{ old('name_bn', $item?->name_bn) }}" maxlength="191">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Min stock level</label>
                            <input type="number" class="form-control" name="min_stock" value="{{ old('min_stock', $item?->min_stock) }}" min="0" step="0.01">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Unit cost (BDT)</label>
                            <input type="number" class="form-control" name="unit_cost" value="{{ old('unit_cost', $item?->unit_cost_poisha ? \App\Support\Money::fromPoisha($item->unit_cost_poisha) : '') }}" min="0" step="0.01">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $item?->status ?? 'active') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ $item ? 'Save changes' : 'Create item' }}</button>
                        <a href="{{ route('admin.inventory-items.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        @if ($item)
                            <button type="submit" form="delete-item" class="btn btn-outline-danger ms-auto">Delete</button>
                        @endif
                    </div>
                </form>

                @if ($item)
                <form id="delete-item" method="POST" action="{{ route('admin.inventory-items.destroy', $item) }}" class="d-none" onsubmit="return confirm('Delete this item?')">
                    @csrf @method('DELETE')
                </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
