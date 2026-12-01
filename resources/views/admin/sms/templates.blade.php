@extends('layouts.app')

@section('title', __('portal.sms.templates_title').' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">{{ __('portal.sms.templates_title') }}</h1>
    </x-slot>
    <a href="{{ route('admin.sms.campaigns.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.sms.back_to_campaigns') }}</a>
</x-page-header>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-semibold">{{ __('portal.sms.new_template') }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.sms.templates.store') }}">
                    @csrf
                    @include('admin.sms.partials.template-fields')
                    <button class="btn btn-sm btn-primary">{{ __('portal.sms.save_template') }}</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('portal.sms.col_name') }}</th>
                            <th>{{ __('portal.sms.message') }}</th>
                            <th>{{ __('portal.sms.col_purpose') }}</th>
                            <th>{{ __('portal.sms.col_status') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($templates as $t)
                            <tr>
                                <td class="fw-semibold">{{ $t->name }}</td>
                                <td class="small text-break" style="max-width:280px">{{ \Illuminate\Support\Str::limit($t->body, 80) }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $t->purpose }}</span></td>
                                <td>
                                    @if($t->is_active)<span class="badge bg-success">{{ __('portal.sms.active') }}</span>
                                    @else<span class="badge bg-secondary">{{ __('portal.sms.inactive') }}</span>@endif
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#tpl-{{ $t->id }}">{{ __('portal.sms.edit') }}</button>
                                    <form method="POST" action="{{ route('admin.sms.templates.destroy', $t) }}" class="d-inline" onsubmit="return confirm(@json(__('portal.sms.delete_confirm')))">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">{{ __('portal.sms.delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                            <tr class="collapse" id="tpl-{{ $t->id }}">
                                <td colspan="5" class="bg-light">
                                    <form method="POST" action="{{ route('admin.sms.templates.update', $t) }}" class="p-2">
                                        @csrf @method('PUT')
                                        @include('admin.sms.partials.template-fields', ['template' => $t])
                                        <button class="btn btn-sm btn-primary">{{ __('portal.sms.save_template') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="5">
                                {{ __('portal.sms.no_templates') }}
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($templates->hasPages())
                <div class="card-footer bg-transparent">{{ $templates->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
