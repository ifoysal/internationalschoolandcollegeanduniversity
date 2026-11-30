@extends('layouts.app')

@section('title', __('portal.webhooks.title').' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">{{ __('portal.webhooks.title') }}</h1>
    <a href="{{ route('admin.webhooks.create') }}" class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ __('portal.webhooks.new') }}</a>
</div>

@if (session('success'))
    <div class="alert alert-success py-2">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>{{ __('portal.webhooks.col_url') }}</th>
                    <th>{{ __('portal.webhooks.col_events') }}</th>
                    <th>{{ __('portal.webhooks.col_status') }}</th>
                    <th>{{ __('portal.webhooks.col_deliveries') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($endpoints as $ep)
                    <tr>
                        <td class="small text-break">{{ $ep->url }}</td>
                        <td><small>{{ empty($ep->events) ? __('portal.webhooks.all_events') : implode(', ', $ep->events) }}</small></td>
                        <td><span class="badge bg-{{ $ep->is_active ? 'success' : 'secondary' }}">{{ $ep->is_active ? __('portal.webhooks.active') : __('portal.webhooks.inactive') }}</span></td>
                        <td><small>{{ $ep->delivered_count }}✓ / {{ $ep->failed_count }}✗</small></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.webhooks.edit', $ep) }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.webhooks.edit') }}</a>
                            <form method="POST" action="{{ route('admin.webhooks.destroy', $ep) }}" class="d-inline" onsubmit="return confirm('{{ __('portal.webhooks.delete_confirm') }}')">@csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">{{ __('portal.webhooks.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">{{ __('portal.webhooks.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">{{ __('portal.webhooks.recent_events') }}</div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead class="table-light">
                <tr><th>{{ __('portal.webhooks.col_event') }}</th><th>{{ __('portal.webhooks.col_endpoint') }}</th><th>{{ __('portal.webhooks.col_status') }}</th><th>{{ __('portal.webhooks.col_attempts') }}</th><th>{{ __('portal.webhooks.col_time') }}</th></tr>
            </thead>
            <tbody>
                @forelse($recentEvents as $we)
                    <tr>
                        <td class="small">{{ $we->event }}</td>
                        <td class="small text-break">{{ $we->endpoint?->url ?? '—' }}</td>
                        <td><span class="badge bg-{{ $we->status === 'delivered' ? 'success' : ($we->status === 'failed' ? 'danger' : 'warning text-dark') }}">{{ $we->status }}</span></td>
                        <td class="small">{{ $we->attempts }}</td>
                        <td class="small text-muted">{{ $we->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">{{ __('portal.webhooks.no_events') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
