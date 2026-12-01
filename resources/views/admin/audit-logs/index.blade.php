@extends('layouts.app')

@section('title', __('portal.audit.title').' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">{{ __('portal.audit.title') }}</h1>
    </x-slot>
    @if(auth()->user()->hasPermission('audit.export'))
        <a href="{{ route('admin.audit-logs.export', request()->query()) }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.audit.export_csv') }}</a>
    @endif
</x-page-header>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small mb-1">{{ __('portal.audit.filter_action') }}</label>
                <input type="text" name="action" class="form-control form-control-sm" value="{{ request('action') }}" placeholder="invoice.*">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">{{ __('portal.audit.filter_actor') }}</label>
                <select name="actor_id" class="form-select form-select-sm">
                    <option value="">{{ __('portal.audit.all') }}</option>
                    @foreach($actors as $a)
                        <option value="{{ $a->id }}" @selected(request('actor_id')==$a->id)>{{ $a->display_name ?? '—' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">{{ __('portal.audit.filter_campus') }}</label>
                <select name="campus_id" class="form-select form-select-sm">
                    <option value="">{{ __('portal.audit.all') }}</option>
                    @foreach($campuses as $c)
                        <option value="{{ $c->id }}" @selected(request('campus_id')==$c->id)>{{ $c->name_en }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">{{ __('portal.audit.from') }}</label>
                <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">{{ __('portal.audit.to') }}</label>
                <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}">
            </div>
            <div class="col-md-2">
                <button class="btn btn-sm btn-outline-primary w-100">{{ __('portal.audit.filter') }}</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>{{ __('portal.audit.col_time') }}</th>
                    <th>{{ __('portal.audit.col_actor') }}</th>
                    <th>{{ __('portal.audit.col_action') }}</th>
                    <th>{{ __('portal.audit.col_subject') }}</th>
                    <th>{{ __('portal.audit.col_ip') }}</th>
                    <th>{{ __('portal.audit.col_reason') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="small text-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                        <td class="small">{{ $log->actor?->display_name ?? '—' }}</td>
                        <td><code class="small">{{ $log->action }}</code></td>
                        <td class="small">{{ class_basename((string) $log->subject_type) }}@if($log->subject_id) <span class="text-muted">#{{ \Illuminate\Support\Str::limit($log->subject_id, 10, '') }}</span>@endif</td>
                        <td class="small text-muted">{{ $log->ip ?? '—' }}</td>
                        <td class="small text-muted">{{ \Illuminate\Support\Str::limit($log->reason, 60) ?: '—' }}</td>
                    </tr>
                @empty
                    <x-table-empty :colspan="6">
                        {{ __('portal.audit.empty') }}
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())
        <div class="card-footer bg-transparent">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
