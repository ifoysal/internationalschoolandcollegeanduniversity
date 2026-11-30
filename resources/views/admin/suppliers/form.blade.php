@extends('layouts.app')

@section('title', ($supplier ? 'Edit' : 'New').' supplier — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $supplier ? 'Edit supplier' : 'New supplier' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $supplier ? route('admin.suppliers.update', $supplier) : route('admin.suppliers.store') }}">
                    @csrf
                    @if ($supplier) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Name *</label>
                            <input type="text" class="form-control" name="name" value="{{ old('name', $supplier?->name) }}" required maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Contact person</label>
                            <input type="text" class="form-control" name="contact_person" value="{{ old('contact_person', $supplier?->contact_person) }}" maxlength="191">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" name="phone" value="{{ old('phone', $supplier?->phone) }}" maxlength="30">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" value="{{ old('email', $supplier?->email) }}" maxlength="191">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">TIN</label>
                            <input type="text" class="form-control" name="tin" value="{{ old('tin', $supplier?->tin) }}" maxlength="30">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="address" rows="2" maxlength="1000">{{ old('address', $supplier?->address) }}</textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $supplier?->status ?? 'active') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ $supplier ? 'Save changes' : 'Create supplier' }}</button>
                        <a href="{{ route('admin.suppliers.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
