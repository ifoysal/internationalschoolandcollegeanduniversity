@extends('layouts.app')

@section('title', ($event ? 'Edit' : 'New').' event — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $event ? 'Edit event: '.$event->title_en : 'New event' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $event ? route('admin.events.update', $event) : route('admin.events.store') }}">
                    @csrf
                    @if ($event) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['draft' => 'Draft', 'pending' => 'Pending', 'published' => 'Published', 'archived' => 'Archived'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $event?->status ?? 'draft') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Event type</label>
                            <input type="text" class="form-control" name="event_type" value="{{ old('event_type', $event?->event_type ?? 'general') }}" placeholder="academic, cultural, sports…">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Starts at</label>
                            <input type="datetime-local" class="form-control" name="starts_at" value="{{ old('starts_at', $event?->starts_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Ends at</label>
                            <input type="datetime-local" class="form-control" name="ends_at" value="{{ old('ends_at', $event?->ends_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Title (English) *</label>
                            <input type="text" class="form-control" name="title_en" value="{{ old('title_en', $event?->title_en) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Title (বাংলা)</label>
                            <input type="text" class="form-control" name="title_bn" value="{{ old('title_bn', $event?->title_bn) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Venue (English)</label>
                            <input type="text" class="form-control" name="venue_en" value="{{ old('venue_en', $event?->venue_en) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Venue (বাংলা)</label>
                            <input type="text" class="form-control" name="venue_bn" value="{{ old('venue_bn', $event?->venue_bn) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Description (English)</label>
                            <textarea class="form-control" name="description_en" rows="6">{{ old('description_en', $event?->description_en) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Description (বাংলা)</label>
                            <textarea class="form-control" name="description_bn" rows="6">{{ old('description_bn', $event?->description_bn) }}</textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Campus</label>
                            <select class="form-select" name="campus_id">
                                <option value="">— All campuses —</option>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $event?->campus_id) === $campus->id)>{{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Cover image</label>
                            <select class="form-select" name="cover_image_id">
                                <option value="">— None —</option>
                                @foreach ($media as $m)
                                    <option value="{{ $m->id }}" @selected(old('cover_image_id', $event?->cover_image_id) === $m->id)>{{ $m->original_name ?? $m->path }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Published at</label>
                            <input type="datetime-local" class="form-control" name="published_at" value="{{ old('published_at', $event?->published_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Expires at</label>
                            <input type="datetime-local" class="form-control" name="expires_at" value="{{ old('expires_at', $event?->expires_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save event</button>
                        <a href="{{ route('admin.events.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
