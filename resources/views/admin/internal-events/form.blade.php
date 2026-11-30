@extends('layouts.app')

@section('title', ($event->exists ? __('portal.events.edit') : __('portal.events.new')).' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">{{ $event->exists ? __('portal.events.edit') : __('portal.events.new') }}</h1>
    <a href="{{ $event->exists ? route('admin.internal-events.show', $event) : route('admin.internal-events.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.events.back') }}</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ $event->exists ? route('admin.internal-events.update', $event) : route('admin.internal-events.store') }}" class="card border-0 shadow-sm">
    @csrf
    @if($event->exists) @method('PUT') @endif
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">{{ __('portal.events.field_title') }} (EN)</label>
                <input type="text" name="title" class="form-control" required maxlength="190" value="{{ old('title', $event->title) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">{{ __('portal.events.field_title') }} (বাং)</label>
                <input type="text" name="title_bn" class="form-control" maxlength="190" value="{{ old('title_bn', $event->title_bn) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">{{ __('portal.events.field_venue') }}</label>
                <input type="text" name="venue" class="form-control" maxlength="190" value="{{ old('venue', $event->venue) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('portal.events.field_campus') }}</label>
                <select name="campus_id" class="form-select">
                    <option value="">{{ __('portal.events.all_campuses') }}</option>
                    @foreach($campuses as $c)
                        <option value="{{ $c->id }}" @selected(old('campus_id', $event->campus_id) === $c->id)>{{ $c->name_en }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('portal.events.field_capacity') }}</label>
                <input type="number" name="capacity" class="form-control" min="1" value="{{ old('capacity', $event->capacity) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">{{ __('portal.events.field_audience') }}</label>
                <select name="audience" class="form-select">
                    @foreach(['all', 'students', 'guardians', 'staff'] as $a)
                        <option value="{{ $a }}" @selected(old('audience', $event->audience ?? 'all') === $a)>{{ __('portal.events.audience_'.$a) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">{{ __('portal.events.field_starts') }}</label>
                <input type="datetime-local" name="starts_at" class="form-control" required value="{{ old('starts_at', $event->starts_at?->format('Y-m-d\TH:i')) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">{{ __('portal.events.field_ends') }}</label>
                <input type="datetime-local" name="ends_at" class="form-control" value="{{ old('ends_at', $event->ends_at?->format('Y-m-d\TH:i')) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">{{ __('portal.events.field_status') }}</label>
                <select name="status" class="form-select">
                    <option value="draft" @selected(old('status', $event->status ?? 'draft') === 'draft')>{{ __('portal.events.status_draft') }}</option>
                    <option value="published" @selected(old('status', $event->status) === 'published')>{{ __('portal.events.status_published') }}</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label">{{ __('portal.events.field_description') }} (EN)</label>
                <textarea name="description" class="form-control" rows="3">{{ old('description', $event->description) }}</textarea>
            </div>
            <div class="col-12">
                <label class="form-label">{{ __('portal.events.field_description') }} (বাং)</label>
                <textarea name="description_bn" class="form-control" rows="3">{{ old('description_bn', $event->description_bn) }}</textarea>
            </div>
        </div>
    </div>
    <div class="card-footer bg-white">
        <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ __('portal.events.save') }}</button>
    </div>
</form>
@endsection
