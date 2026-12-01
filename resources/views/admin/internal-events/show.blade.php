@extends('layouts.app')

@section('title', $event->title.' — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('events.manage'); @endphp
<x-page-header>
    <x-slot name="heading">
        <div>
            <a href="{{ route('admin.internal-events.index') }}" class="text-muted small">&larr; {{ __('portal.events.title') }}</a>
            <h1 class="h5 mb-0 mt-1">{{ $event->title }}
                <span class="badge bg-{{ $event->status === 'published' ? 'success' : ($event->status === 'cancelled' ? 'danger' : 'secondary') }}">{{ __('portal.events.status_'.$event->status) }}</span>
            </h1>
            <small class="text-muted">
                {{ $event->starts_at->format('d M Y, h:i A') }}@if($event->ends_at) — {{ $event->ends_at->format('h:i A') }}@endif
                @if($event->venue) · {{ $event->venue }}@endif
                @if($event->capacity) · {{ __('portal.events.capacity_of', ['count' => $event->capacity]) }}@endif
            </small>
        </div>
    </x-slot>
    @if($canManage && $event->status !== 'cancelled')
        <div class="d-flex gap-2">
            @if($event->status === 'draft')
                <form method="POST" action="{{ route('admin.internal-events.publish', $event) }}">@csrf
                    <button class="btn btn-sm btn-success">{{ __('portal.events.publish') }}</button>
                </form>
            @endif
            <a href="{{ route('admin.internal-events.edit', $event) }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.events.edit') }}</a>
            <form method="POST" action="{{ route('admin.internal-events.cancel', $event) }}" onsubmit="return confirm('{{ __('portal.events.cancel_confirm') }}')">@csrf
                <button class="btn btn-sm btn-outline-danger">{{ __('portal.events.cancel_event') }}</button>
            </form>
            <form method="POST" action="{{ route('admin.internal-events.destroy', $event) }}" onsubmit="return confirm('{{ __('portal.events.delete_confirm') }}')">@csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger">{{ __('portal.events.delete') }}</button>
            </form>
        </div>
    @endif
</x-page-header>

@if (session('success'))
    <div class="alert alert-success py-2">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

@if($event->description)
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body" style="white-space:pre-wrap">{{ $event->description }}</div>
</div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">{{ __('portal.events.registrations') }}</span>
        <small class="text-muted">{{ __('portal.events.registered_count', ['count' => $event->registrations->where('status', '!=', 'cancelled')->count()]) }}</small>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>{{ __('portal.events.col_user') }}</th>
                    <th>{{ __('portal.events.col_status') }}</th>
                    <th>{{ __('portal.events.col_registered_at') }}</th>
                    @if($canManage)<th></th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($registrations as $reg)
                    <tr>
                        <td>{{ $reg->user?->profile?->full_name_en ?? $reg->user?->email ?? '—' }}</td>
                        <td><span class="badge bg-{{ $reg->status === 'registered' ? 'success' : ($reg->status === 'waitlisted' ? 'warning text-dark' : 'secondary') }}">{{ __('portal.events.reg_'.$reg->status) }}</span></td>
                        <td><small>{{ $reg->registered_at?->format('d M Y, h:i A') ?? '—' }}</small></td>
                        @if($canManage)
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.internal-events.registrations.update', $reg) }}" class="d-flex gap-1 justify-content-end">
                                    @csrf @method('PUT')
                                    <select name="status" class="form-select form-select-sm" style="width:auto">
                                        @foreach(['registered', 'waitlisted', 'cancelled'] as $s)
                                            <option value="{{ $s }}" @selected($reg->status === $s)>{{ __('portal.events.reg_'.$s) }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-sm btn-outline-secondary">{{ __('portal.events.update') }}</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <x-table-empty :colspan="4">
                        {{ __('portal.events.no_registrations') }}
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($registrations->hasPages())
        <div class="card-footer bg-white">{{ $registrations->links() }}</div>
    @endif
</div>

@if($canManage && $event->status === 'published')
<div class="card border-0 shadow-sm mt-3">
    <div class="card-header bg-white fw-semibold">{{ __('portal.events.register_user') }}</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.internal-events.registrations.store', $event) }}" class="d-flex gap-2">
            @csrf
            <select name="user_id" class="form-select" required>
                <option value="">{{ __('portal.events.select_user') }}</option>
                @foreach($users as $u)
                    <option value="{{ $u['id'] }}" @disabled(in_array($u['id'], $registeredIds))>{{ $u['name'] }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary text-nowrap">{{ __('portal.events.register') }}</button>
        </form>
    </div>
</div>
@endif
@endsection
