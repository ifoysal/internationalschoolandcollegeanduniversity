@extends('layouts.app')

@section('title', ($vehicle ? 'Edit' : 'New').' vehicle — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $vehicle ? 'Edit vehicle' : 'New vehicle' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $vehicle ? route('admin.vehicles.update', $vehicle) : route('admin.vehicles.store') }}">
                    @csrf
                    @if ($vehicle) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Vehicle no. *</label>
                            <input type="text" class="form-control" name="vehicle_no" value="{{ old('vehicle_no', $vehicle?->vehicle_no) }}" required maxlength="30">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Type *</label>
                            <select class="form-select" name="type" required>
                                @foreach (['bus' => 'Bus', 'minibus' => 'Minibus', 'van' => 'Van', 'car' => 'Car', 'tempo' => 'Tempo', 'other' => 'Other'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('type', $vehicle?->type ?? 'bus') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Campus</label>
                            <select class="form-select" name="campus_id">
                                <option value="">— None —</option>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $vehicle?->campus_id) === $campus->id)>{{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Capacity</label>
                            <input type="number" class="form-control" name="capacity" value="{{ old('capacity', $vehicle?->capacity) }}" min="1" max="200">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Registration no.</label>
                            <input type="text" class="form-control" name="registration_no" value="{{ old('registration_no', $vehicle?->registration_no) }}" maxlength="40">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Make / model</label>
                            <input type="text" class="form-control" name="make_model" value="{{ old('make_model', $vehicle?->make_model) }}" maxlength="120">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Color</label>
                            <input type="text" class="form-control" name="color" value="{{ old('color', $vehicle?->color) }}" maxlength="30">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Insurance expiry</label>
                            <input type="date" class="form-control" name="insurance_expiry_on" value="{{ old('insurance_expiry_on', $vehicle?->insurance_expiry_on?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Fitness expiry</label>
                            <input type="date" class="form-control" name="fitness_expiry_on" value="{{ old('fitness_expiry_on', $vehicle?->fitness_expiry_on?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['active' => 'Active', 'inactive' => 'Inactive', 'maintenance' => 'Maintenance', 'retired' => 'Retired'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $vehicle?->status ?? 'active') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ $vehicle ? 'Save changes' : 'Create vehicle' }}</button>
                        <a href="{{ route('admin.vehicles.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
