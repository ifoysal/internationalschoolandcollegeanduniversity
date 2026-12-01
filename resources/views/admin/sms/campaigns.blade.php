@extends('layouts.app')

@section('title', __('portal.sms.campaigns_title').' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">{{ __('portal.sms.campaigns_title') }}</h1>
    </x-slot>
    <a href="{{ route('admin.sms.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.sms.back_to_sms') }}</a>
</x-page-header>

@if (session('success'))
    <div class="alert alert-success py-2">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger py-2">{{ session('error') }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-semibold">{{ __('portal.sms.new_campaign') }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.sms.campaigns.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">{{ __('portal.sms.campaign_name') }}</label>
                        <input type="text" name="name" class="form-control form-control-sm" required maxlength="160">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">{{ __('portal.sms.message') }}</label>
                        <textarea name="body" class="form-control form-control-sm" rows="4" required maxlength="1000"></textarea>
                        <div class="form-text">{{ __('portal.sms.char_hint') }}</div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">{{ __('portal.sms.audience') }}</label>
                            <select name="audience" class="form-select form-select-sm">
                                @foreach($audiences as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">{{ __('portal.sms.campus_filter') }}</label>
                            <select name="campus_id" class="form-select form-select-sm">
                                <option value="">{{ __('portal.sms.all_campuses') }}</option>
                                @foreach($campuses as $c)
                                    <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">{{ __('portal.sms.purpose') }}</label>
                        <select name="purpose" class="form-select form-select-sm">
                            <option value="promotional">{{ __('portal.sms.promo') }}</option>
                            <option value="transactional">{{ __('portal.sms.transactional') }}</option>
                        </select>
                    </div>
                    <button class="btn btn-sm btn-primary">{{ __('portal.sms.send_campaign') }}</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('portal.sms.col_name') }}</th>
                            <th>{{ __('portal.sms.col_recipients') }}</th>
                            <th>{{ __('portal.sms.col_sent_failed') }}</th>
                            <th>{{ __('portal.sms.col_status') }}</th>
                            <th>{{ __('portal.sms.col_date') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($campaigns as $c)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $c->name }}</div>
                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($c->body, 60) }}</div>
                                </td>
                                <td>{{ $c->recipient_count }}</td>
                                <td><span class="text-success">{{ $c->sent_count }}</span> / <span class="text-danger">{{ $c->failed_count }}</span></td>
                                <td><span class="badge bg-{{ ['sent'=>'success','sending'=>'warning text-dark','failed'=>'danger','queued'=>'secondary'][$c->status] ?? 'secondary' }}">{{ $c->status }}</span></td>
                                <td class="small">{{ $c->created_at->format('d M Y H:i') }}</td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="5">
                                {{ __('portal.sms.no_campaigns') }}
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($campaigns->hasPages())
                <div class="card-footer bg-transparent">{{ $campaigns->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
