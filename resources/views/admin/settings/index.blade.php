@extends('layouts.app')

@section('title', __('portal.settings.title').' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <div>
            <h1 class="h4 mb-1">{{ __('portal.settings.title') }}</h1>
            <p class="text-muted mb-0 small">{{ $institution->name_en }}</p>
        </div>
    </x-slot>
</x-page-header>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif

<div class="row g-4">
    {{-- Section navigation: vertical pills on desktop, scrollable row on mobile --}}
    <div class="col-12 col-lg-3">
        <nav class="erp-settings-nav" aria-label="{{ __('portal.settings.title') }}">
            <div class="d-flex flex-lg-column flex-row flex-nowrap gap-1 overflow-auto pb-2 pb-lg-0">
                @foreach ($tabs as $key => $label)
                    <a class="erp-settings-tab {{ $tab === $key ? 'active' : '' }}"
                       href="{{ route('admin.settings.index', ['tab' => $key]) }}"
                       @if ($tab === $key) aria-current="page" @endif>
                        <span>{{ $label }}</span>
                        @if ($tab === $key)
                            <i class="bi bi-check2 ms-auto" aria-hidden="true"></i>
                        @endif
                    </a>
                @endforeach
            </div>
        </nav>
    </div>

    <div class="col-12 col-lg-9">
        <div class="card erp-card">
            <div class="card-body p-4">
                <div class="mb-4">
                    <h2 class="h6 mb-1">{{ $tabs[$tab] ?? __('portal.settings.title') }}</h2>
                    <p class="text-muted small mb-0">{{ $tabDescs[$tab] ?? '' }}</p>
                </div>

                <form method="POST" action="{{ route('admin.settings.update') }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="tab" value="{{ $tab }}">

                    <div class="row g-3">
                        @foreach ($fields as $field)
                            @php $fid = 'f_'.\Illuminate\Support\Str::slug($field['name']); @endphp
                            <div class="{{ $field['type'] === 'toggle' ? 'col-12' : 'col-12 col-md-6' }}">
                                @if ($field['type'] === 'toggle')
                                    <div class="form-check form-switch erp-settings-toggle">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                               id="{{ $fid }}"
                                               name="{{ $field['name'] }}" value="1"
                                               {{ $field['value'] === '1' || $field['value'] === true || $field['value'] === 1 ? 'checked' : '' }}>
                                        <label class="form-check-label" for="{{ $fid }}">
                                            {{ __($field['label']) }}
                                        </label>
                                    </div>
                                @else
                                    <label class="form-label" for="{{ $fid }}">
                                        {{ __($field['label']) }}
                                    </label>

                                    @if ($field['type'] === 'textarea')
                                        <textarea class="form-control" id="{{ $fid }}"
                                                  name="{{ $field['name'] }}" rows="3">{{ old($field['name'], $field['value']) }}</textarea>
                                    @elseif ($field['type'] === 'select' || $field['type'] === 'grading_scale')
                                        <select class="form-select" id="{{ $fid }}"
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
                                               class="form-control" id="{{ $fid }}"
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
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2 me-1" aria-hidden="true"></i>{{ __('portal.settings.save') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .erp-settings-nav {
        position: sticky;
        top: 1rem;
    }
    .erp-settings-tab {
        display: flex;
        align-items: center;
        gap: .5rem;
        padding: .5rem .75rem;
        border-radius: .5rem;
        color: var(--bs-body-color);
        text-decoration: none;
        font-size: .9rem;
        white-space: nowrap;
        border: 1px solid transparent;
    }
    .erp-settings-tab:hover {
        background: var(--bs-tertiary-bg);
    }
    .erp-settings-tab.active {
        background: var(--bs-primary);
        border-color: var(--bs-primary);
        color: #fff;
    }
    .erp-settings-toggle {
        padding: .65rem .75rem;
        border: 1px solid var(--bs-border-color);
        border-radius: .5rem;
        background: var(--bs-tertiary-bg);
    }
    @media (max-width: 991.98px) {
        .erp-settings-nav {
            position: static;
        }
        .erp-settings-tab {
            border-color: var(--bs-border-color);
            background: var(--bs-body-bg);
        }
        .erp-settings-tab.active {
            background: var(--bs-primary);
            color: #fff;
        }
    }
</style>
@endpush
