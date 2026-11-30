@extends('layouts.app')

@section('title', __('portal.settings.title').' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ __('portal.settings.title') }}</h1>
        <p class="text-muted mb-0 small">{{ $institution->name_en }}</p>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif

<ul class="nav nav-tabs mb-4">
    @foreach ($tabs as $key => $label)
        <li class="nav-item">
            <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
               href="{{ route('admin.settings.index', ['tab' => $key]) }}">{{ $label }}</a>
        </li>
    @endforeach
</ul>

<div class="card erp-card">
    <div class="card-body p-4" style="max-width: 720px">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="tab" value="{{ $tab }}">

            @foreach ($fields as $field)
                <div class="mb-3">
                    @if ($field['type'] === 'toggle')
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch"
                                   id="f_{{ \Illuminate\Support\Str::slug($field['name']) }}"
                                   name="{{ $field['name'] }}" value="1"
                                   {{ $field['value'] === '1' || $field['value'] === true || $field['value'] === 1 ? 'checked' : '' }}>
                            <label class="form-check-label" for="f_{{ \Illuminate\Support\Str::slug($field['name']) }}">
                                {{ __($field['label']) }}
                            </label>
                        </div>
                    @else
                        <label class="form-label" for="f_{{ \Illuminate\Support\Str::slug($field['name']) }}">
                            {{ __($field['label']) }}
                        </label>

                        @if ($field['type'] === 'textarea')
                            <textarea class="form-control" id="f_{{ \Illuminate\Support\Str::slug($field['name']) }}"
                                      name="{{ $field['name'] }}" rows="3">{{ old($field['name'], $field['value']) }}</textarea>
                        @elseif ($field['type'] === 'select' || $field['type'] === 'grading_scale')
                            <select class="form-select" id="f_{{ \Illuminate\Support\Str::slug($field['name']) }}"
                                    name="{{ $field['name'] }}">
                                <option value="">—</option>
                                @foreach (($field['options'] ?? []) as $value => $optionLabel)
                                    <option value="{{ $value }}"
                                        {{ (string) old($field['name'], $field['value']) === (string) $value ? 'selected' : '' }}>
                                        {{ $optionLabel }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <input type="{{ $field['type'] === 'number' ? 'number' : $field['type'] }}"
                                   class="form-control" id="f_{{ \Illuminate\Support\Str::slug($field['name']) }}"
                                   name="{{ $field['name'] }}"
                                   value="{{ old($field['name'], $field['value']) }}"
                                   @if ($field['type'] === 'number') step="1" @endif>
                        @endif
                    @endif

                    @error($field['name'])
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
            @endforeach

            <div class="d-flex justify-content-end gap-2 mt-4">
                <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                    {{ __('portal.settings.save') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
