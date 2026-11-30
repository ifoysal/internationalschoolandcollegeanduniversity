@extends('layouts.app')

@section('title', __('portal.events.title').' — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('events.manage'); @endphp
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">{{ __('portal.events.title') }}</h1>
    @if($canManage)
        <a href="{{ route('admin.internal-events.create') }}" class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ __('portal.events.new') }}</a>
    @endif
</div>

@if (session('success'))
    <div class="alert alert-success py-2">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>{{ __('portal.events.col_event') }}</th>
                    <th>{{ __('portal.events.col_when') }}</th>
                    <th>{{ __('portal.events.col_venue') }}</th>
                    <th>{{ __('portal.events.col_status') }}</th>
                    <th>{{ __('portal.events.col_registrations') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($events as $event)
                    <tr>
                        <td>
                            <a href="{{ route('admin.internal-events.show', $event) }}" class="fw-semibold text-decoration-none">{{ $event->title }}</a>
                            @if($event->title_bn)<br><small class="text-muted">{{ $event->title_bn }}</small>@endif
                        </td>
                        <td><small>{{ $event->starts_at->format('d M Y, h:i A') }}</small></td>
                        <td><small>{{ $event->venue ?? '—' }}</small></td>
                        <td><span class="badge bg-{{ $event->status === 'published' ? 'success' : ($event->status === 'cancelled' ? 'danger' : 'secondary') }}">{{ __('portal.events.status_'.$event->status) }}</span></td>
                        <td><small>{{ $event->registered_count }}</small></td>
                        <td class="text-end">
                            @if($canManage && $event->status !== 'cancelled')
                                <a href="{{ route('admin.internal-events.edit', $event) }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.events.edit') }}</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('portal.events.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $events->links() }}
@endsection
