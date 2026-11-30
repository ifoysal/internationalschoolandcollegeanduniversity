@extends('layouts.app')

@section('title', ($endpoint->exists ? __('portal.webhooks.edit') : __('portal.webhooks.new')).' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">{{ $endpoint->exists ? __('portal.webhooks.edit') : __('portal.webhooks.new') }}</h1>
    <a href="{{ route('admin.webhooks.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.webhooks.back') }}</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ $endpoint->exists ? route('admin.webhooks.update', $endpoint) : route('admin.webhooks.store') }}" class="card border-0 shadow-sm">
    @csrf
    @if($endpoint->exists) @method('PUT') @endif
    <div class="card-body">
        <div class="mb-3">
            <label class="form-label">{{ __('portal.webhooks.field_url') }}</label>
            <input type="url" name="url" class="form-control" required maxlength="500" value="{{ old('url', $endpoint->url) }}" placeholder="https://example.com/hooks/erp">
        </div>
        <div class="mb-3">
            <label class="form-label">{{ __('portal.webhooks.field_secret') }}</label>
            <input type="text" name="secret" class="form-control" minlength="16" maxlength="200" value="{{ old('secret') }}" autocomplete="off">
            <small class="text-muted">
                {{ $endpoint->exists ? __('portal.webhooks.secret_keep') : __('portal.webhooks.secret_hint') }}
            </small>
        </div>
        <div class="mb-3">
            <label class="form-label d-block">{{ __('portal.webhooks.field_events') }}</label>
            @foreach($events as $ev)
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="events[]" value="{{ $ev }}" id="ev_{{ $ev }}" @checked(in_array($ev, old('events', $endpoint->events ?? [])))>
                    <label class="form-check-label small" for="ev_{{ $ev }}">{{ $ev }}</label>
                </div>
            @endforeach
            <div><small class="text-muted">{{ __('portal.webhooks.events_hint') }}</small></div>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $endpoint->exists ? $endpoint->is_active : true))>
            <label class="form-check-label" for="is_active">{{ __('portal.webhooks.field_active') }}</label>
        </div>
    </div>
    <div class="card-footer bg-white">
        <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ __('portal.webhooks.save') }}</button>
    </div>
</form>
@endsection
