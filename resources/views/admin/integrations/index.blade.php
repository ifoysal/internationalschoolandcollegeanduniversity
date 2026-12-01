@extends('layouts.app')

@section('title', __('portal.integrations.title').' — '.config('app.name'))

@section('content')
@php
    $canManage = auth()->user()->hasPermission('integrations.manage');
    $typeMeta = [
        'sms' => ['icon' => 'chat-dots', 'label' => __('portal.integrations.type_sms')],
        'payment' => ['icon' => 'credit-card', 'label' => __('portal.integrations.type_payment')],
        'mail' => ['icon' => 'envelope', 'label' => __('portal.integrations.type_mail')],
        'storage' => ['icon' => 'device-hdd', 'label' => __('portal.integrations.type_storage')],
        'system' => ['icon' => 'gear', 'label' => __('portal.integrations.type_system')],
    ];
    $typeOrder = ['sms', 'payment', 'mail', 'storage', 'system'];
@endphp
<x-page-header>
    <x-slot name="heading">
        <div>
            <h1 class="h4 mb-1">{{ __('portal.integrations.title') }}</h1>
            <p class="text-muted mb-0 small">{{ __('portal.integrations.subtitle') }}</p>
        </div>
    </x-slot>
</x-page-header>

@if (session('status'))<div class="alert alert-success py-2">{{ session('status') }}</div>@endif
@if (session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif

@php
    // Stable section order, then any unknown types last.
    $orderedGroups = collect($typeOrder)->filter(fn ($t) => $groups->has($t))
        ->merge($groups->keys()->reject(fn ($t) => in_array($t, $typeOrder, true)));
@endphp
@forelse($orderedGroups as $type)
    @php $rows = $groups[$type]; $meta = $typeMeta[$type] ?? $typeMeta['system']; @endphp
    <h2 class="h6 text-uppercase text-muted fw-semibold mt-4 mb-3" style="letter-spacing:.06em">
        <i class="bi bi-{{ $meta['icon'] }} me-1" aria-hidden="true"></i>{{ $meta['label'] }}
    </h2>
    <div class="row g-3 mb-2">
        @foreach($rows as $i)
            @php $def = $defs[$i->key] ?? null; @endphp
            <div class="col-12 col-md-6 col-xl-4">
                <div class="card erp-card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div class="min-w-0">
                                <div class="fw-semibold text-truncate">{{ $i->name }}</div>
                                <div class="text-muted small text-truncate">{{ $i->provider ?? $i->key }}</div>
                            </div>
                            <div class="d-flex flex-column align-items-end gap-1 flex-shrink-0">
                                <span class="badge {{ $i->is_active ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $i->is_active ? __('portal.integrations.active') : __('portal.integrations.inactive') }}
                                </span>
                                @if ($def['is_default'] ?? false)
                                    <span class="badge text-bg-light border">{{ __('portal.integrations.default') }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="small mt-3">
                            <div class="d-flex justify-content-between py-1">
                                <span class="text-muted">{{ __('portal.integrations.col_credentials') }}</span>
                                <span>
                                    @if ($def['configured'] ?? $i->credentials_encrypted)
                                        <span class="text-success"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>{{ __('portal.integrations.configured') }}</span>
                                    @else
                                        <span class="text-danger"><i class="bi bi-x-circle me-1" aria-hidden="true"></i>{{ __('portal.integrations.not_configured') }}</span>
                                    @endif
                                </span>
                            </div>
                            <div class="d-flex justify-content-between py-1">
                                <span class="text-muted">{{ __('portal.integrations.col_last_tested') }}</span>
                                <span class="text-end">
                                    {{ $i->last_tested_at?->format('d M Y H:i') ?? '—' }}
                                    @php $lastTest = $i->settings['last_test'] ?? null; @endphp
                                    @if ($lastTest)
                                        <br><span class="{{ $lastTest['ok'] ? 'text-success' : 'text-danger' }}">
                                            {{ $lastTest['ok'] ? '✓' : '✗' }} {{ \Illuminate\Support\Str::limit($lastTest['message'], 60) }}
                                        </span>
                                    @endif
                                </span>
                            </div>
                        </div>

                        @if ($canManage)
                            <div class="mt-auto pt-3 d-flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('admin.integrations.test', $i) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-primary" {{ ($def['configured'] ?? true) ? '' : 'disabled' }}>
                                        <i class="bi bi-plug me-1" aria-hidden="true"></i>{{ __('portal.integrations.test') }}
                                    </button>
                                </form>
                                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#int-{{ $i->id }}">
                                    {{ __('portal.sms.edit') }}
                                </button>
                                <form method="POST" action="{{ route('admin.integrations.toggle', $i) }}" class="ms-auto">
                                    @csrf
                                    <button class="btn btn-sm {{ $i->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                        {{ $i->is_active ? __('portal.integrations.deactivate') : __('portal.integrations.activate') }}
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>

                    @if ($canManage)
                        <div class="collapse" id="int-{{ $i->id }}">
                            <div class="card-footer bg-transparent border-top">
                                <form method="POST" action="{{ route('admin.integrations.update', $i) }}">
                                    @csrf @method('PUT')
                                    <label class="form-label small">{{ __('portal.integrations.settings_json') }}</label>
                                    <textarea name="settings" rows="4" class="form-control form-control-sm font-monospace" placeholder='{"key":"value"}'>{{ $i->settings ? json_encode(collect($i->settings)->except('last_test')->all(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '' }}</textarea>
                                    <div class="mt-2"><button class="btn btn-sm btn-primary">{{ __('portal.sms.save_template') }}</button></div>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@empty
    <div class="alert alert-secondary mt-3">{{ __('portal.integrations.empty') }}</div>
@endforelse
@endsection
