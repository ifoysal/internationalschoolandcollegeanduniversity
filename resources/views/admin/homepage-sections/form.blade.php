@extends('layouts.app')

@section('title', ($section ? 'Edit' : 'New').' homepage section — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $section ? 'Edit section' : 'New homepage section' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $section ? route('admin.homepage-sections.update', $section) : route('admin.homepage-sections.store') }}">
                    @csrf
                    @if ($section) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Type *</label>
                            <select class="form-select" name="type" required>
                                @foreach ($types as $v => $l)
                                    <option value="{{ $v }}" @selected(old('type', $section?->type) === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Data source</label>
                            <select class="form-select" name="data_source">
                                @foreach ($dataSources as $v => $l)
                                    <option value="{{ $v }}" @selected(old('data_source', $section?->data_source ?? 'manual') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Sort order</label>
                            <input type="number" class="form-control" name="sort_order" value="{{ old('sort_order', $section?->sort_order ?? 0) }}" min="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Audience</label>
                            <select class="form-select" name="audience">
                                @foreach (['all' => 'Everyone', 'student' => 'Students', 'parent' => 'Parents', 'staff' => 'Staff', 'public' => 'Public'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('audience', $section?->audience ?? 'all') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Title (English)</label>
                            <input type="text" class="form-control" name="title_en" value="{{ old('title_en', $section?->title_en) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Title (বাংলা)</label>
                            <input type="text" class="form-control" name="title_bn" value="{{ old('title_bn', $section?->title_bn) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Subtitle (English)</label>
                            <input type="text" class="form-control" name="subtitle_en" value="{{ old('subtitle_en', $section?->subtitle_en) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Subtitle (বাংলা)</label>
                            <input type="text" class="form-control" name="subtitle_bn" value="{{ old('subtitle_bn', $section?->subtitle_bn) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Body (English)</label>
                            <textarea class="form-control" name="body_en" rows="5">{{ old('body_en', $section?->body_en) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Body (বাংলা)</label>
                            <textarea class="form-control" name="body_bn" rows="5">{{ old('body_bn', $section?->body_bn) }}</textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">CTA label (EN)</label>
                            <input type="text" class="form-control" name="cta_label_en" value="{{ old('cta_label_en', $section?->cta_label_en) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">CTA label (BN)</label>
                            <input type="text" class="form-control" name="cta_label_bn" value="{{ old('cta_label_bn', $section?->cta_label_bn) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">CTA URL</label>
                            <input type="text" class="form-control" name="cta_url" value="{{ old('cta_url', $section?->cta_url) }}" placeholder="/programs or https://…">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Image</label>
                            <select class="form-select" name="image_id">
                                <option value="">— None —</option>
                                @foreach ($media as $m)
                                    <option value="{{ $m->id }}" @selected(old('image_id', $section?->image_id) === $m->id)>{{ $m->original_name ?? $m->path }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Campus scope</label>
                            <select class="form-select" name="campus_id">
                                <option value="">— All campuses —</option>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $section?->campus_id) === $campus->id)>{{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Education level</label>
                            <select class="form-select" name="education_level_id">
                                <option value="">— All levels —</option>
                                @foreach ($levels as $level)
                                    <option value="{{ $level->id }}" @selected(old('education_level_id', $section?->education_level_id) === $level->id)>{{ $level->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Visible from</label>
                            <input type="datetime-local" class="form-control" name="starts_at" value="{{ old('starts_at', $section?->starts_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Visible until</label>
                            <input type="datetime-local" class="form-control" name="ends_at" value="{{ old('ends_at', $section?->ends_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_visible" value="1" id="is_visible" @checked(old('is_visible', $section?->is_visible ?? true))>
                                <label class="form-check-label" for="is_visible">Visible on homepage</label>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save section</button>
                        <a href="{{ route('admin.homepage-sections.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
