@extends('layouts.app')

@section('title', __('portal.calendar.title').' — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('academic_years.manage'); @endphp
<x-page-header>
    <x-slot name="heading"><h1 class="h4 mb-0">{{ __('portal.calendar.title') }}</h1></x-slot>
</x-page-header>

@if (session('status'))<div class="alert alert-success py-2">{{ session('status') }}</div>@endif
@if (session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif

@if ($canManage)
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-transparent fw-semibold">{{ __('portal.calendar.new_event') }}</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.calendar.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-3">
                <label class="form-label small">{{ __('portal.calendar.year') }}</label>
                <select name="academic_year_id" class="form-select form-select-sm" required>
                    @foreach($years as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">{{ __('portal.calendar.campus') }}</label>
                <select name="campus_id" class="form-select form-select-sm">
                    <option value="">{{ __('portal.calendar.all_campuses') }}</option>
                    @foreach($campuses as $c)<option value="{{ $c->id }}">{{ $c->name_en }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">{{ __('portal.calendar.event_title') }}</label>
                <input type="text" name="title" class="form-control form-control-sm" required maxlength="200">
            </div>
            <div class="col-md-1">
                <label class="form-label small">{{ __('portal.calendar.type') }}</label>
                <select name="type" class="form-select form-select-sm">
                    @foreach($types as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label small">{{ __('portal.calendar.from') }}</label>
                <input type="date" name="starts_on" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-1">
                <label class="form-label small">{{ __('portal.calendar.to') }}</label>
                <input type="date" name="ends_on" class="form-control form-control-sm">
            </div>
            <div class="col-md-1"><button class="btn btn-sm btn-primary w-100">{{ __('portal.forms.add') }}</button></div>
        </form>
    </div>
</div>
@endif

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2">
            <select name="year" class="form-select form-select-sm" style="max-width:180px" onchange="this.form.submit()">
                <option value="">{{ __('portal.calendar.all_years') }}</option>
                @foreach($years as $y)<option value="{{ $y->id }}" @selected(request('year')===$y->id)>{{ $y->name }}</option>@endforeach
            </select>
            <select name="type" class="form-select form-select-sm" style="max-width:140px" onchange="this.form.submit()">
                <option value="">{{ __('portal.sms.all_statuses') }}</option>
                @foreach($types as $t)<option value="{{ $t }}" @selected(request('type')===$t)>{{ $t }}</option>@endforeach
            </select>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>{{ __('portal.calendar.col_date') }}</th>
                    <th>{{ __('portal.calendar.event_title') }}</th>
                    <th>{{ __('portal.calendar.type') }}</th>
                    <th>{{ __('portal.calendar.year') }}</th>
                    <th>{{ __('portal.calendar.campus') }}</th>
                    @if($canManage)<th></th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($events as $e)
                    <tr>
                        <td class="small text-nowrap">{{ $e->starts_on->format('d M Y') }}@if($e->ends_on && $e->ends_on->ne($e->starts_on)) → {{ $e->ends_on->format('d M Y') }}@endif</td>
                        <td class="fw-semibold">{{ $e->title }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $e->type }}</span></td>
                        <td class="small">{{ $e->academicYear?->name }}</td>
                        <td class="small">{{ $e->campus?->name_en ?? __('portal.calendar.all_campuses') }}</td>
                        @if($canManage)
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#ev-{{ $e->id }}">{{ __('portal.sms.edit') }}</button>
                            <form method="POST" action="{{ route('admin.calendar.destroy', $e) }}" class="d-inline" onsubmit="return confirm(@json(__('portal.sms.delete_confirm')))">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">{{ __('portal.sms.delete') }}</button>
                            </form>
                        </td>
                        @endif
                    </tr>
                    @if($canManage)
                    <tr class="collapse" id="ev-{{ $e->id }}">
                        <td colspan="6" class="bg-light">
                            <form method="POST" action="{{ route('admin.calendar.update', $e) }}" class="p-2 row g-2 align-items-end">
                                @csrf @method('PUT')
                                <div class="col-md-3">
                                    <label class="form-label small">{{ __('portal.calendar.year') }}</label>
                                    <select name="academic_year_id" class="form-select form-select-sm">
                                        @foreach($years as $y)<option value="{{ $y->id }}" @selected($e->academic_year_id===$y->id)>{{ $y->name }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small">{{ __('portal.calendar.campus') }}</label>
                                    <select name="campus_id" class="form-select form-select-sm">
                                        <option value="">{{ __('portal.calendar.all_campuses') }}</option>
                                        @foreach($campuses as $c)<option value="{{ $c->id }}" @selected($e->campus_id===$c->id)>{{ $c->name_en }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small">{{ __('portal.calendar.event_title') }}</label>
                                    <input type="text" name="title" class="form-control form-control-sm" value="{{ $e->title }}" required maxlength="200">
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label small">{{ __('portal.calendar.type') }}</label>
                                    <select name="type" class="form-select form-select-sm">
                                        @foreach($types as $t)<option value="{{ $t }}" @selected($e->type===$t)>{{ $t }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label small">{{ __('portal.calendar.from') }}</label>
                                    <input type="date" name="starts_on" class="form-control form-control-sm" value="{{ $e->starts_on->format('Y-m-d') }}" required>
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label small">{{ __('portal.calendar.to') }}</label>
                                    <input type="date" name="ends_on" class="form-control form-control-sm" value="{{ $e->ends_on?->format('Y-m-d') }}">
                                </div>
                                <div class="col-md-1"><button class="btn btn-sm btn-primary w-100">{{ __('portal.sms.save_template') }}</button></div>
                            </form>
                        </td>
                    </tr>
                    @endif
                @empty
                    <x-table-empty :colspan="$canManage ? 6 : 5">
                        {{ __('portal.calendar.empty') }}
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($events->hasPages())<div class="card-footer bg-transparent">{{ $events->links() }}</div>@endif
</div>
@endsection
