@extends('layouts.app')

@section('title', __('portal.system_jobs.title').' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading"><h1 class="h4 mb-0">{{ __('portal.system_jobs.title') }}</h1></x-slot>
</x-page-header>

@if (session('status'))<div class="alert alert-success py-2">{{ session('status') }}</div>@endif
@if (session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-semibold">{{ __('portal.system_jobs.job_log') }}</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('portal.system_jobs.col_job') }}</th>
                            <th>{{ __('portal.system_jobs.col_queue') }}</th>
                            <th>{{ __('portal.system_jobs.col_status') }}</th>
                            <th>{{ __('portal.system_jobs.col_ran_at') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $log)
                            <tr>
                                <td class="small">{{ $log->job_name }}@if($log->error) <span class="text-danger" title="{{ $log->error }}">⚠</span>@endif</td>
                                <td class="small">{{ $log->queue ?? '—' }}</td>
                                <td>
                                    <span class="badge {{ $log->status === 'completed' ? 'bg-success' : ($log->status === 'failed' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                        {{ $log->status }}
                                    </span>
                                </td>
                                <td class="small text-nowrap">{{ ($log->finished_at ?? $log->started_at ?? $log->created_at)?->format('d M Y H:i') }}</td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="4">{{ __('portal.system_jobs.empty_jobs') }}</x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-semibold">{{ __('portal.system_jobs.import_batches') }}</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('portal.system_jobs.col_type') }}</th>
                            <th>{{ __('portal.system_jobs.col_status') }}</th>
                            <th>{{ __('portal.system_jobs.col_rows') }}</th>
                            <th>{{ __('portal.system_jobs.col_by') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($imports as $b)
                            <tr>
                                <td class="small">{{ $b->type }}<br><span class="text-muted">{{ $b->created_at?->format('d M Y H:i') }}</span></td>
                                <td>
                                    <span class="badge {{ $b->status === 'completed' ? 'bg-success' : ($b->status === 'failed' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                        {{ $b->status }}
                                    </span>
                                </td>
                                <td class="small">{{ $b->processed_rows }}/{{ $b->total_rows }}@if($b->failed_rows) <span class="text-danger">({{ $b->failed_rows }} ✗)</span>@endif</td>
                                <td class="small">{{ $b->user?->display_name ?? '—' }}</td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="4">{{ __('portal.system_jobs.empty_batches') }}</x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
