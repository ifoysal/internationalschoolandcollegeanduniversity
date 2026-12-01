@extends('layouts.app')

@section('title', __('portal.promotions.title').' — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('enrollments.manage'); @endphp
<x-page-header>
    <x-slot name="heading"><h1 class="h4 mb-0">{{ __('portal.promotions.title') }}</h1></x-slot>
</x-page-header>

@if (session('status'))<div class="alert alert-success py-2">{{ session('status') }}</div>@endif
@if (session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif

@if ($canManage)
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-transparent fw-semibold">{{ __('portal.promotions.run_title') }}</div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.promotions.index') }}" class="row g-2 align-items-end mb-3">
            <div class="col-md-4">
                <label class="form-label small">{{ __('portal.promotions.from_section') }}</label>
                <select name="from_year_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">{{ __('portal.promotions.all_years') }}</option>
                    @foreach($years as $y)<option value="{{ $y->id }}" @selected(request('from_year_id')===$y->id)>{{ $y->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small">{{ __('portal.promotions.from_section') }}</label>
                <select name="from_section_id" class="form-select form-select-sm">
                    <option value="">{{ __('portal.promotions.select_section') }}</option>
                    @foreach($sections as $s)<option value="{{ $s->id }}" @selected(request('from_section_id')===$s->id)>{{ $s->class?->name_en }} — {{ $s->name }} ({{ $s->academicYear?->name }})</option>@endforeach
                </select>
            </div>
            <div class="col-md-4 text-muted small align-self-center">
                @if(isset($preview)) {{ __('portal.promotions.preview') }}: <strong>{{ $preview ?? 0 }}</strong> @endif
            </div>
        </form>

        <form method="POST" action="{{ route('admin.promotions.run') }}" class="row g-2 align-items-end">
            @csrf
            <input type="hidden" name="from_year_id" value="{{ request('from_year_id') }}">
            <input type="hidden" name="from_section_id" value="{{ request('from_section_id') }}">
            <div class="col-md-4">
                <label class="form-label small">{{ __('portal.promotions.to_year') }}</label>
                <select name="to_year_id" class="form-select form-select-sm" required>
                    <option value="">{{ __('portal.promotions.select_year') }}</option>
                    @foreach($years as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small">{{ __('portal.promotions.to_section') }}</label>
                <select name="to_section_id" class="form-select form-select-sm" required>
                    <option value="">{{ __('portal.promotions.select_section') }}</option>
                    @foreach($sections as $s)<option value="{{ $s->id }}">{{ $s->class?->name_en }} — {{ $s->name }} ({{ $s->academicYear?->name }})</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">{{ __('portal.promotions.policy') }}</label>
                <select name="policy_id" class="form-select form-select-sm">
                    <option value="">{{ __('portal.promotions.default_policy') }}</option>
                    @foreach($policies as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-1"><button class="btn btn-sm btn-primary w-100" @disabled(! request('from_section_id'))>{{ __('portal.promotions.run') }}</button></div>
        </form>
    </div>
</div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent fw-semibold">{{ __('portal.promotions.history') }}</div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>{{ __('portal.promotions.col_student') }}</th>
                    <th>{{ __('portal.promotions.col_from') }}</th>
                    <th>{{ __('portal.promotions.col_to') }}</th>
                    <th>{{ __('portal.promotions.col_policy') }}</th>
                    <th>{{ __('portal.promotions.col_approved_by') }}</th>
                    <th>{{ __('portal.promotions.col_run_at') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recent as $p)
                    <tr>
                        <td class="small fw-semibold">{{ $p->fromEnrollment?->student?->profile?->name_en ?? '—' }}</td>
                        <td class="small">{{ $p->fromEnrollment?->section?->name }}<br><span class="text-muted">{{ $p->fromEnrollment?->academicYear?->name }}</span></td>
                        <td class="small">{{ $p->toEnrollment?->section?->name }}<br><span class="text-muted">{{ $p->toEnrollment?->academicYear?->name }}</span></td>
                        <td class="small">{{ $p->policy?->name ?? '—' }}</td>
                        <td class="small">{{ $p->approver?->display_name ?? '—' }}</td>
                        <td class="small text-nowrap">{{ $p->created_at?->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <x-table-empty :colspan="6">{{ __('portal.promotions.empty') }}</x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
