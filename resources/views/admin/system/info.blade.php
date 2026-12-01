@extends('layouts.app')

@section('title', __('portal.system_info.title').' — '.config('app.name'))
@section('page_heading', __('portal.system_info.title'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">{{ __('portal.system_info.title') }}</h1>
        <div class="text-muted small">{{ __('portal.system_info.subtitle') }}</div>
    </x-slot>
</x-page-header>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header">{{ __('portal.system_info.institution') }}</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5">{{ __('portal.system_info.name_en') }}</dt>
                    <dd class="col-sm-7">{{ $institution?->name_en ?? '—' }}</dd>
                    <dt class="col-sm-5">{{ __('portal.system_info.name_bn') }}</dt>
                    <dd class="col-sm-7">{{ $institution?->name_bn ?? '—' }}</dd>
                    <dt class="col-sm-5">{{ __('portal.system_info.status') }}</dt>
                    <dd class="col-sm-7">
                        @if ($institution)
                            <x-status-badge :status="$institution->status" />
                        @else
                            —
                        @endif
                    </dd>
                    <dt class="col-sm-5">{{ __('portal.system_info.timezone') }}</dt>
                    <dd class="col-sm-7">{{ config('app.timezone') }}</dd>
                    <dt class="col-sm-5">{{ __('portal.system_info.locale') }}</dt>
                    <dd class="col-sm-7">{{ strtoupper(app()->getLocale()) }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header">{{ __('portal.system_info.software') }}</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5">{{ __('portal.system_info.product') }}</dt>
                    <dd class="col-sm-7">{{ __('portal.footer.erp') }} v{{ config('app.version', '1.0') }}</dd>
                    <dt class="col-sm-5">Laravel</dt>
                    <dd class="col-sm-7">{{ app()->version() }}</dd>
                    <dt class="col-sm-5">PHP</dt>
                    <dd class="col-sm-7">{{ PHP_VERSION }}</dd>
                    <dt class="col-sm-5">{{ __('portal.system_info.environment') }}</dt>
                    <dd class="col-sm-7">{{ app()->environment() }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header">{{ __('portal.system_info.health') }}</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0 align-middle">
                    <tbody>
                        @foreach ($health as $key => $check)
                            <tr>
                                <td class="ps-3">{{ __('portal.system_info.health_'.$key) }}</td>
                                <td class="text-muted small">{{ $check['detail'] }}</td>
                                <td class="pe-3 text-end">
                                    @if ($check['ok'])
                                        <span class="badge text-bg-success">{{ __('portal.system_info.ok') }}</span>
                                    @else
                                        <span class="badge text-bg-danger">{{ __('portal.system_info.failed') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header">{{ __('portal.system_info.records') }}</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0 align-middle">
                    <tbody>
                        <tr><td class="ps-3">{{ __('portal.system_info.campuses') }}</td><td class="pe-3 text-end fw-semibold">{{ $counts['campuses'] }}</td></tr>
                        <tr><td class="ps-3">{{ __('portal.system_info.users') }}</td><td class="pe-3 text-end fw-semibold">{{ $counts['users'] }}</td></tr>
                        <tr><td class="ps-3">{{ __('portal.system_info.students') }}</td><td class="pe-3 text-end fw-semibold">{{ $counts['students'] }}</td></tr>
                        <tr><td class="ps-3">{{ __('portal.system_info.employees') }}</td><td class="pe-3 text-end fw-semibold">{{ $counts['employees'] }}</td></tr>
                        <tr><td class="ps-3">{{ __('portal.system_info.academic_years') }}</td><td class="pe-3 text-end fw-semibold">{{ $counts['academic_years'] }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header">{{ __('portal.system_info.modules') }}</div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($modules as $key)
                        <span class="badge text-bg-light border">{{ __($key) }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header">{{ __('portal.system_info.recent_activity') }}</div>
            <div class="card-body p-0">
                @if ($recentActivity->isEmpty())
                    <p class="text-muted small p-3 mb-0">{{ __('portal.system_info.no_activity') }}</p>
                @else
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">{{ __('portal.audit.col_time') }}</th>
                                <th>{{ __('portal.audit.col_actor') }}</th>
                                <th>{{ __('portal.audit.col_action') }}</th>
                                <th class="pe-3">{{ __('portal.audit.col_subject') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentActivity as $log)
                                <tr>
                                    <td class="ps-3 small">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                    <td class="small">{{ $log->actor?->display_name ?? '—' }}</td>
                                    <td class="small"><code>{{ $log->action }}</code></td>
                                    <td class="pe-3 small text-muted">{{ class_basename((string) $log->subject_type) }}#{{ $log->subject_id }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
