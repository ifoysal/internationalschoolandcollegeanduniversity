@extends('layouts.app')

@section('title', __('portal.integrations.title').' — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('integrations.manage'); @endphp
<x-page-header>
    <x-slot name="heading"><h1 class="h4 mb-0">{{ __('portal.integrations.title') }}</h1></x-slot>
</x-page-header>

@if (session('status'))<div class="alert alert-success py-2">{{ session('status') }}</div>@endif
@if (session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>{{ __('portal.integrations.col_name') }}</th>
                    <th>{{ __('portal.integrations.col_provider') }}</th>
                    <th>{{ __('portal.integrations.col_status') }}</th>
                    <th>{{ __('portal.integrations.col_credentials') }}</th>
                    <th>{{ __('portal.integrations.col_last_tested') }}</th>
                    @if($canManage)<th></th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($integrations as $i)
                    <tr>
                        <td class="fw-semibold">{{ $i->name }}<br><span class="text-muted small">{{ $i->key }}</span></td>
                        <td class="small">{{ $i->provider ?? '—' }}</td>
                        <td>
                            <span class="badge {{ $i->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $i->is_active ? __('portal.integrations.active') : __('portal.integrations.inactive') }}</span>
                        </td>
                        <td class="small">{{ $i->credentials_encrypted ? __('portal.integrations.configured') : __('portal.integrations.not_configured') }}</td>
                        <td class="small text-nowrap">{{ $i->last_tested_at?->format('d M Y H:i') ?? '—' }}</td>
                        @if($canManage)
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#int-{{ $i->id }}">{{ __('portal.sms.edit') }}</button>
                            <form method="POST" action="{{ route('admin.integrations.toggle', $i) }}" class="d-inline">
                                @csrf
                                <button class="btn btn-sm {{ $i->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $i->is_active ? __('portal.integrations.deactivate') : __('portal.integrations.activate') }}</button>
                            </form>
                        </td>
                        @endif
                    </tr>
                    @if($canManage)
                    <tr class="collapse" id="int-{{ $i->id }}">
                        <td colspan="6" class="bg-light">
                            <form method="POST" action="{{ route('admin.integrations.update', $i) }}" class="p-2">
                                @csrf @method('PUT')
                                <label class="form-label small">{{ __('portal.integrations.settings_json') }}</label>
                                <textarea name="settings" rows="4" class="form-control form-control-sm font-monospace" placeholder='{"key":"value"}'>{{ $i->settings ? json_encode($i->settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '' }}</textarea>
                                <div class="mt-2"><button class="btn btn-sm btn-primary">{{ __('portal.sms.save_template') }}</button></div>
                            </form>
                        </td>
                    </tr>
                    @endif
                @empty
                    <x-table-empty :colspan="$canManage ? 6 : 5">{{ __('portal.integrations.empty') }}</x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
