@extends('layouts.app')

@section('title', __('portal.taxonomy.title').' — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('subjects.manage'); @endphp
<x-page-header>
    <x-slot name="heading"><h1 class="h4 mb-0">{{ __('portal.taxonomy.title') }}</h1></x-slot>
</x-page-header>

@if (session('status'))<div class="alert alert-success py-2">{{ session('status') }}</div>@endif
@if (session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent fw-semibold">{{ __('portal.taxonomy.categories') }}</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 align-middle">
                    <tbody>
                        @forelse($categories as $c)
                            <tr>
                                <td>{{ $c->name_en }}@if($c->name_bn) <span class="text-muted small">· {{ $c->name_bn }}</span>@endif</td>
                                @if($canManage)
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.subject-taxonomy.categories.destroy', $c) }}" class="d-inline" onsubmit="return confirm(@json(__('portal.sms.delete_confirm')))">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">{{ __('portal.sms.delete') }}</button>
                                    </form>
                                </td>
                                @endif
                            </tr>
                        @empty
                            <x-table-empty :colspan="2">{{ __('portal.taxonomy.empty') }}</x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($canManage)
            <div class="card-footer bg-transparent">
                <form method="POST" action="{{ route('admin.subject-taxonomy.categories.store') }}" class="d-flex gap-2">
                    @csrf
                    <input type="text" name="name_en" class="form-control form-control-sm" placeholder="{{ __('portal.taxonomy.name_en') }}" required>
                    <input type="text" name="name_bn" class="form-control form-control-sm" placeholder="{{ __('portal.taxonomy.name_bn') }}">
                    <button class="btn btn-sm btn-primary">{{ __('portal.forms.add') }}</button>
                </form>
            </div>
            @endif
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent fw-semibold">{{ __('portal.taxonomy.groups') }}</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 align-middle">
                    <tbody>
                        @forelse($groups as $g)
                            <tr>
                                <td>{{ $g->name_en }}@if($g->name_bn) <span class="text-muted small">· {{ $g->name_bn }}</span>@endif</td>
                                @if($canManage)
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.subject-taxonomy.groups.destroy', $g) }}" class="d-inline" onsubmit="return confirm(@json(__('portal.sms.delete_confirm')))">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">{{ __('portal.sms.delete') }}</button>
                                    </form>
                                </td>
                                @endif
                            </tr>
                        @empty
                            <x-table-empty :colspan="2">{{ __('portal.taxonomy.empty') }}</x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($canManage)
            <div class="card-footer bg-transparent">
                <form method="POST" action="{{ route('admin.subject-taxonomy.groups.store') }}" class="d-flex gap-2">
                    @csrf
                    <input type="text" name="name_en" class="form-control form-control-sm" placeholder="{{ __('portal.taxonomy.name_en') }}" required>
                    <input type="text" name="name_bn" class="form-control form-control-sm" placeholder="{{ __('portal.taxonomy.name_bn') }}">
                    <button class="btn btn-sm btn-primary">{{ __('portal.forms.add') }}</button>
                </form>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
