@extends('layouts.app')

@section('title', ($driver ? 'Edit' : 'New').' driver — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $driver ? 'Edit driver' : 'New driver' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $driver ? route('admin.drivers.update', $driver) : route('admin.drivers.store') }}">
                    @csrf
                    @if ($driver) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Name *</label>
                            <input type="text" class="form-control" name="name" value="{{ old('name', $driver?->name) }}" required maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (Bangla)</label>
                            <input type="text" class="form-control" name="name_bn" value="{{ old('name_bn', $driver?->name_bn) }}" maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" name="phone" value="{{ old('phone', $driver?->phone) }}" maxlength="30">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Linked user account</label>
                            <select class="form-select" name="user_id">
                                <option value="">— None —</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}" @selected(old('user_id', $driver?->user_id) === $user->id)>{{ $user->profile?->full_name_en ?? $user->email }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">License no.</label>
                            <input type="text" class="form-control" name="license_no" value="{{ old('license_no', $driver?->license_no) }}" maxlength="40">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">License expiry</label>
                            <input type="date" class="form-control" name="license_expiry_on" value="{{ old('license_expiry_on', $driver?->license_expiry_on?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $driver?->status ?? 'active') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ $driver ? 'Save changes' : 'Create driver' }}</button>
                        <a href="{{ route('admin.drivers.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
