@extends('layouts.app')

@section('title', $campaign->name.' — '.config('app.name'))

@section('content')
@php
    $statusBadge = ['sent'=>'success','sending'=>'warning text-dark','scheduled'=>'info text-dark','partial'=>'warning text-dark','failed'=>'danger','cancelled'=>'secondary'][$campaign->status] ?? 'secondary';
    $queued = $campaign->recipient_count - $campaign->sent_count - $campaign->failed_count;
@endphp
<x-page-header>
    <x-slot name="heading">
        <div>
            <h1 class="h4 mb-1">{{ $campaign->name }} <span class="badge bg-{{ $statusBadge }} align-middle">{{ $campaign->status }}</span></h1>
            <p class="text-muted mb-0 small">
                {{ __('portal.sms.col_audience') }}: {{ $campaign->audience }}
                @if($campaign->campus) · {{ $campaign->campus->name_en }}@endif
                · {{ __('portal.sms.col_purpose') }}: {{ $campaign->purpose }}
                @if($campaign->sender_id) · {{ __('portal.sms.col_sender') }}: {{ $campaign->sender_id }}@endif
                @if($campaign->scheduled_at) · {{ __('portal.sms.scheduled_for') }}: {{ $campaign->scheduled_at->format('d M Y H:i') }}@endif
                @if($campaign->completed_at) · {{ __('portal.sms.completed_at') }}: {{ $campaign->completed_at->format('d M Y H:i') }}@endif
            </p>
        </div>
    </x-slot>
    <div class="d-flex gap-2">
        @if(in_array($campaign->status, ['partial','failed','sent']) && $campaign->failed_count > 0)
            <form method="POST" action="{{ route('admin.sms.campaigns.retry', $campaign) }}">
                @csrf
                <button class="btn btn-sm btn-outline-primary">{{ __('portal.sms.retry_failed') }} ({{ $campaign->failed_count }})</button>
            </form>
        @endif
        @if(in_array($campaign->status, ['scheduled','sending']))
            <form method="POST" action="{{ route('admin.sms.campaigns.cancel', $campaign) }}" onsubmit="return confirm(@json(__('portal.sms.cancel_confirm')))">
                @csrf
                <button class="btn btn-sm btn-outline-danger">{{ __('portal.sms.cancel_campaign') }}</button>
            </form>
        @endif
        <a href="{{ route('admin.sms.campaigns.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.sms.back_to_campaigns') }}</a>
    </div>
</x-page-header>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger py-2">{{ session('error') }}</div>
@endif

<div class="row g-3 mb-4">
    @foreach([
        ['label' => __('portal.sms.stat_recipients'), 'value' => $campaign->recipient_count, 'cls' => ''],
        ['label' => __('portal.sms.stat_sent'), 'value' => $campaign->sent_count, 'cls' => 'text-success'],
        ['label' => __('portal.sms.stat_failed'), 'value' => $campaign->failed_count, 'cls' => 'text-danger'],
        ['label' => __('portal.sms.stat_queued'), 'value' => max(0, $queued), 'cls' => 'text-warning'],
    ] as $stat)
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm"><div class="card-body py-3">
                <div class="text-muted small text-uppercase">{{ $stat['label'] }}</div>
                <div class="h4 mb-0 {{ $stat['cls'] }}">{{ $stat['value'] }}</div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="small text-muted mb-1">{{ __('portal.sms.message') }}</div>
        <div>{{ $campaign->body }}</div>
        @if($campaign->template)
            <div class="small text-muted mt-2">{{ __('portal.sms.from_template') }}: {{ $campaign->template->name }}</div>
        @endif
        <div class="small text-muted mt-1">{{ __('portal.sms.created_by') }}: {{ $campaign->creator?->display_name ?? '—' }} · {{ $campaign->created_at->format('d M Y H:i') }}</div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
        <span class="fw-semibold">{{ __('portal.sms.delivery_log') }}</span>
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="q" class="form-control form-control-sm" style="max-width:160px" placeholder="{{ __('portal.sms.search_recipient') }}" value="{{ request('q') }}">
            <select name="status" class="form-select form-select-sm" style="max-width:140px" onchange="this.form.submit()">
                <option value="">{{ __('portal.sms.all_statuses') }}</option>
                @foreach($statuses as $s)
                    <option value="{{ $s }}" @selected(request('status')===$s)>{{ $s }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>{{ __('portal.sms.col_recipient') }}</th>
                    <th>{{ __('portal.sms.col_status') }}</th>
                    <th>{{ __('portal.sms.col_error') }}</th>
                    <th>{{ __('portal.sms.col_sent') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="small font-monospace">{{ $log->recipient }}</td>
                        <td><span class="badge bg-{{ ['sent'=>'success','delivered'=>'success','queued'=>'warning text-dark','cancelled'=>'secondary','failed'=>'danger'][$log->status] ?? 'secondary' }}">{{ $log->status }}</span></td>
                        <td class="small text-danger">{{ \Illuminate\Support\Str::limit($log->error, 80) ?: '—' }}</td>
                        <td class="small">{{ $log->sent_at?->format('d M H:i') ?? '—' }}</td>
                    </tr>
                @empty
                    <x-table-empty :colspan="4">
                        {{ __('portal.sms.no_logs') }}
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
