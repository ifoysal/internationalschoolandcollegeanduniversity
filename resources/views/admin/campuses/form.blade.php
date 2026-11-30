@extends('layouts.app')

@section('title', ($campus ? 'Edit' : 'New').' campus — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $campus ? 'Edit campus' : 'New campus' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST"
                      action="{{ $campus ? route('admin.campuses.update', $campus) : route('admin.campuses.store') }}">
                    @csrf
                    @if ($campus) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="code" class="form-label">Code *</label>
                            <input type="text" class="form-control" id="code" name="code"
                                   value="{{ old('code', $campus?->code) }}" required maxlength="30">
                        </div>
                        <div class="col-md-4">
                            <label for="type" class="form-label">Type *</label>
                            <select class="form-select" id="type" name="type" required>
                                @foreach (['school' => 'School', 'college' => 'College', 'university' => 'University', 'mixed' => 'Mixed'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('type', $campus?->type) === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="status" class="form-label">Status *</label>
                            <select class="form-select" id="status" name="status" required>
                                @foreach (['active' => 'Active', 'suspended' => 'Suspended', 'closed' => 'Closed'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $campus?->status ?? 'active') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="name_en" class="form-label">Name (English) *</label>
                            <input type="text" class="form-control" id="name_en" name="name_en"
                                   value="{{ old('name_en', $campus?->name_en) }}" required maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label for="name_bn" class="form-label">Name (Bangla)</label>
                            <input type="text" class="form-control" id="name_bn" name="name_bn"
                                   value="{{ old('name_bn', $campus?->name_bn) }}" maxlength="191">
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="2"
                                      maxlength="1000">{{ old('address', $campus?->address) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="text" class="form-control" id="phone" name="phone"
                                   value="{{ old('phone', $campus?->phone) }}" maxlength="30">
                        </div>
                        <div class="col-md-6">
                            <label for="cover_image_id" class="form-label">Cover image (public site)</label>
                            <select class="form-select" id="cover_image_id" name="cover_image_id">
                                <option value="">— None —</option>
                                @foreach (($media ?? []) as $m)
                                    <option value="{{ $m->id }}" @selected(old('cover_image_id', $campus?->cover_image_id) === $m->id)>{{ $m->original_name ?? $m->path }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Shown on the public campuses page. Upload via Website → Media Library.</div>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $campus ? 'Save changes' : 'Create campus' }}
                        </button>
                        <a href="{{ $campus ? route('admin.campuses.show', $campus) : route('admin.campuses.index') }}"
                           class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
