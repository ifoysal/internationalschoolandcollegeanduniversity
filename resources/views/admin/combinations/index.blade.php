@extends('layouts.app')

@section('title', __('portal.combinations.title').' — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('subjects.manage'); @endphp
<x-page-header>
    <x-slot name="heading"><h1 class="h4 mb-0">{{ __('portal.combinations.title') }}</h1></x-slot>
</x-page-header>

@if (session('status'))<div class="alert alert-success py-2">{{ session('status') }}</div>@endif
@if (session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif

@if ($canManage)
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.subject-combinations.groups.store') }}" class="d-flex gap-2">
            @csrf
            <select name="program_id" class="form-select form-select-sm" style="max-width:260px" required>
                <option value="">{{ __('portal.combinations.select_program') }}</option>
                @foreach($programs as $p)<option value="{{ $p->id }}">{{ $p->name_en }}</option>@endforeach
            </select>
            <input type="text" name="name" class="form-control form-control-sm" placeholder="{{ __('portal.combinations.group_name') }}" required maxlength="60">
            <button class="btn btn-sm btn-primary">{{ __('portal.forms.add') }}</button>
        </form>
    </div>
</div>
@endif

@forelse($groups as $group)
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
        <div class="fw-semibold">{{ $group->name }} <span class="text-muted small">· {{ $group->program?->name_en }}</span></div>
        @if($canManage)
        <form method="POST" action="{{ route('admin.subject-combinations.groups.destroy', $group) }}" class="d-inline" onsubmit="return confirm(@json(__('portal.sms.delete_confirm')))">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger">{{ __('portal.sms.delete') }}</button>
        </form>
        @endif
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>{{ __('portal.combinations.col_name') }}</th>
                    <th>{{ __('portal.combinations.col_subjects') }}</th>
                    @if($canManage)<th></th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($group->combinations as $comb)
                    <tr>
                        <td class="fw-semibold">{{ $comb->name }}</td>
                        <td class="small">
                            @foreach($comb->items as $item)
                                <span class="badge bg-light text-dark border me-1">{{ $item->subject?->code }}: {{ $item->subject?->name_en }}</span>
                            @endforeach
                        </td>
                        @if($canManage)
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#cb-{{ $comb->id }}">{{ __('portal.sms.edit') }}</button>
                            <form method="POST" action="{{ route('admin.subject-combinations.destroy', $comb) }}" class="d-inline" onsubmit="return confirm(@json(__('portal.sms.delete_confirm')))">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">{{ __('portal.sms.delete') }}</button>
                            </form>
                        </td>
                        @endif
                    </tr>
                    @if($canManage)
                    <tr class="collapse" id="cb-{{ $comb->id }}">
                        <td colspan="3" class="bg-light">
                            <form method="PUT" action="{{ route('admin.subject-combinations.items.update', $comb) }}" class="p-2">
                                @csrf @method('PUT')
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label small">{{ __('portal.combinations.col_name') }}</label>
                                        <input type="text" name="name" class="form-control form-control-sm" value="{{ $comb->name }}" required maxlength="120">
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label small">{{ __('portal.combinations.select_subjects') }}</label>
                                        <select name="subject_ids[]" class="form-select form-select-sm" multiple size="4">
                                            @foreach($subjects as $s)
                                                <option value="{{ $s->id }}" @selected($comb->items->pluck('subject_id')->contains($s->id))>{{ $s->code }} — {{ $s->name_en }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <button class="btn btn-sm btn-primary mt-2">{{ __('portal.sms.save_template') }}</button>
                            </form>
                        </td>
                    </tr>
                    @endif
                @empty
                    <x-table-empty :colspan="$canManage ? 3 : 2">{{ __('portal.combinations.empty') }}</x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($canManage)
    <div class="card-footer bg-transparent">
        <form method="POST" action="{{ route('admin.subject-combinations.store') }}" class="row g-2 align-items-end">
            @csrf
            <input type="hidden" name="group_id" value="{{ $group->id }}">
            <div class="col-md-4">
                <label class="form-label small">{{ __('portal.combinations.col_name') }}</label>
                <input type="text" name="name" class="form-control form-control-sm" required maxlength="120">
            </div>
            <div class="col-md-8">
                <label class="form-label small">{{ __('portal.combinations.select_subjects') }}</label>
                <select name="subject_ids[]" class="form-select form-select-sm" multiple size="3">
                    @foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->code }} — {{ $s->name_en }}</option>@endforeach
                </select>
            </div>
            <div class="col-12"><button class="btn btn-sm btn-primary">{{ __('portal.forms.add') }}</button></div>
        </form>
    </div>
    @endif
</div>
@empty
<div class="card border-0 shadow-sm"><div class="card-body text-muted">{{ __('portal.combinations.no_groups') }}</div></div>
@endforelse
@endsection
