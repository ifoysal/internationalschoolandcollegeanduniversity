@extends('layouts.app')

@section('title', __('portal.analytics.title').' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">{{ __('portal.analytics.title') }}</h1>
    </x-slot>
    <form method="GET" class="d-flex gap-2">
        <select name="campus_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">{{ __('portal.analytics.all_campuses') }}</option>
            @foreach($campuses as $c)
                <option value="{{ $c->id }}" @selected($campusFilter === $c->id)>{{ $c->name_en }}</option>
            @endforeach
        </select>
    </form>
</x-page-header>

<div class="row g-3 mb-4">
    @foreach($kpis as $kpi)
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:42px;height:42px;background:rgba(13,110,120,.1);color:var(--erp-teal)">
                        <i class="bi bi-{{ $kpi['icon'] }}"></i>
                    </div>
                    <div>
                        <div class="fs-5 fw-bold">{{ $kpi['value'] }}</div>
                        <small class="text-muted">{{ $kpi['label'] }}</small>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

@php
    $maxEnroll = max(1, ...$enrollments);
    $attVals = array_map(fn ($v) => $v ?? 0, $attendance);
@endphp

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">{{ __('portal.analytics.new_enrollments') }}</div>
            <div class="card-body">
                <div class="d-flex align-items-end gap-2" style="height:180px">
                    @foreach($enrollments as $i => $v)
                        <div class="flex-fill d-flex flex-column align-items-center gap-1">
                            <small class="fw-semibold">{{ $v ?: '' }}</small>
                            <div class="w-100 rounded-top" style="height:{{ max(2, $v / $maxEnroll * 140) }}px;background:var(--erp-teal);opacity:.85" title="{{ $months[$i] }}: {{ $v }}"></div>
                            <small class="text-muted" style="font-size:.7rem">{{ \Illuminate\Support\Str::substr($months[$i], 0, 3) }}</small>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">{{ __('portal.analytics.fee_collections') }}</div>
            <div class="card-body">
                <div class="d-flex align-items-end gap-2" style="height:180px">
                    @foreach($collections as $i => $v)
                        @php $h = $v > 0 ? max(2, $v / max(1, max($collections)) * 140) : 2; @endphp
                        <div class="flex-fill d-flex flex-column align-items-center gap-1">
                            <small class="fw-semibold">{{ $v > 0 ? \App\Support\Money::format($v) : '' }}</small>
                            <div class="w-100 rounded-top" style="height:{{ $h }}px;background:#c9a227;opacity:.9" title="{{ $months[$i] }}: {{ \App\Support\Money::format($v) }}"></div>
                            <small class="text-muted" style="font-size:.7rem">{{ \Illuminate\Support\Str::substr($months[$i], 0, 3) }}</small>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">{{ __('portal.analytics.attendance_rate') }}</div>
            <div class="card-body">
                <div class="d-flex align-items-end gap-2" style="height:180px">
                    @foreach($attendance as $i => $v)
                        @php $h = $v !== null ? max(2, $v / 100 * 140) : 2; @endphp
                        <div class="flex-fill d-flex flex-column align-items-center gap-1">
                            <small class="fw-semibold">{{ $v !== null ? $v.'%' : '—' }}</small>
                            <div class="w-100 rounded-top" style="height:{{ $h }}px;background:#4a7c59;opacity:.9" title="{{ $months[$i] }}: {{ $v !== null ? $v.'%' : '—' }}"></div>
                            <small class="text-muted" style="font-size:.7rem">{{ \Illuminate\Support\Str::substr($months[$i], 0, 3) }}</small>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
