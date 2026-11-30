@extends('layouts.app')

@section('title', ($shift ? 'Edit' : 'New').' shift — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $shift ? 'Edit shift' : 'New shift' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $shift ? route('admin.shifts.update', $shift) : route('admin.shifts.store') }}">
                    @csrf
                    @if ($shift) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Campus *</label>
                            <select class="form-select" name="campus_id" required>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $shift?->campus_id) === $campus->id)>{{ $campus->code }} — {{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name *</label>
                            <input type="text" class="form-control" name="name" value="{{ old('name', $shift?->name) }}" required maxlength="60" placeholder="Morning">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Starts at</label>
                            <input type="time" class="form-control" name="starts_at" value="{{ old('starts_at', $shift?->starts_at ? substr($shift->starts_at, 0, 5) : null) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ends at</label>
                            <input type="time" class="form-control" name="ends_at" value="{{ old('ends_at', $shift?->ends_at ? substr($shift->ends_at, 0, 5) : null) }}">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $shift ? 'Save changes' : 'Create shift' }}
                        </button>
                        <a href="{{ route('admin.shifts.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
