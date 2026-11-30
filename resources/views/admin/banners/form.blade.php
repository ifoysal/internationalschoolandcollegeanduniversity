@extends('layouts.app')

@section('title', ($banner ? 'Edit' : 'New').' banner — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $banner ? 'Edit banner' : 'New banner' }}</h1>
                @if ($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif

                <form method="POST" action="{{ $banner ? route('admin.banners.update', $banner) : route('admin.banners.store') }}">
                    @csrf
                    @if ($banner) @method('PUT') @endif
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Placement *</label>
                            <select class="form-select" name="placement" required>
                                @foreach ($placements as $v => $l)
                                    <option value="{{ $v }}" @selected(old('placement', $banner?->placement ?? 'home_top') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Sort order</label>
                            <input type="number" class="form-control" name="sort_order" value="{{ old('sort_order', $banner?->sort_order ?? 0) }}" min="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Starts at</label>
                            <input type="datetime-local" class="form-control" name="starts_at" value="{{ old('starts_at', $banner?->starts_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Ends at</label>
                            <input type="datetime-local" class="form-control" name="ends_at" value="{{ old('ends_at', $banner?->ends_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Title (EN)</label>
                            <input type="text" class="form-control" name="title_en" value="{{ old('title_en', $banner?->title_en) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Title (BN)</label>
                            <input type="text" class="form-control" name="title_bn" value="{{ old('title_bn', $banner?->title_bn) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Subtitle (EN)</label>
                            <input type="text" class="form-control" name="subtitle_en" value="{{ old('subtitle_en', $banner?->subtitle_en) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Subtitle (BN)</label>
                            <input type="text" class="form-control" name="subtitle_bn" value="{{ old('subtitle_bn', $banner?->subtitle_bn) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Desktop image</label>
                            <select class="form-select" name="image_desktop_id">
                                <option value="">— None —</option>
                                @foreach ($media as $m)
                                    <option value="{{ $m->id }}" @selected(old('image_desktop_id', $banner?->image_desktop_id) === $m->id)>{{ $m->original_name ?? $m->path }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mobile image</label>
                            <select class="form-select" name="image_mobile_id">
                                <option value="">— None —</option>
                                @foreach ($media as $m)
                                    <option value="{{ $m->id }}" @selected(old('image_mobile_id', $banner?->image_mobile_id) === $m->id)>{{ $m->original_name ?? $m->path }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">CTA label (EN)</label>
                            <input type="text" class="form-control" name="cta_label_en" value="{{ old('cta_label_en', $banner?->cta_label_en) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">CTA label (BN)</label>
                            <input type="text" class="form-control" name="cta_label_bn" value="{{ old('cta_label_bn', $banner?->cta_label_bn) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">CTA URL</label>
                            <input type="text" class="form-control" name="cta_url" value="{{ old('cta_url', $banner?->cta_url) }}" placeholder="/admissions/inquire">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Campus scope</label>
                            <select class="form-select" name="campus_id">
                                <option value="">— All campuses —</option>
                                @foreach ($campuses as $c)
                                    <option value="{{ $c->id }}" @selected(old('campus_id', $banner?->campus_id) === $c->id)>{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Education level</label>
                            <select class="form-select" name="education_level_id">
                                <option value="">— All levels —</option>
                                @foreach ($levels as $l)
                                    <option value="{{ $l->id }}" @selected(old('education_level_id', $banner?->education_level_id) === $l->id)>{{ $l->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input" name="is_visible" value="1" id="bv" @checked(old('is_visible', $banner?->is_visible ?? true))>
                                <label class="form-check-label" for="bv">Visible</label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save banner</button>
                        <a href="{{ route('admin.banners.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
