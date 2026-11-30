@extends('layouts.app')

@section('title', ($type ? 'Edit' : 'New').' leave type — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $type ? 'Edit leave type' : 'New leave type' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $type ? route('admin.leave-types.update', $type) : route('admin.leave-types.store') }}">
                    @csrf
                    @if ($type) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Campus</label>
                            <select class="form-select" name="campus_id">
                                <option value="">— All campuses —</option>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $type?->campus_id) === $campus->id)>{{ $campus->code }} — {{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Code *</label>
                            <input type="text" class="form-control" name="code" value="{{ old('code', $type?->code) }}" required maxlength="30">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Max days</label>
                            <input type="number" min="1" class="form-control" name="max_days" value="{{ old('max_days', $type?->max_days) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (English) *</label>
                            <input type="text" class="form-control" name="name_en" value="{{ old('name_en', $type?->name_en) }}" required maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (Bangla)</label>
                            <input type="text" class="form-control" name="name_bn" value="{{ old('name_bn', $type?->name_bn) }}" maxlength="191">
                        </div>
                        <div class="col-md-4">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" name="is_paid" value="1" id="is_paid" @checked(old('is_paid', $type?->is_paid ?? true))>
                                <label class="form-check-label" for="is_paid">Paid leave</label>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $type ? 'Save changes' : 'Create leave type' }}
                        </button>
                        <a href="{{ route('admin.leave-types.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
