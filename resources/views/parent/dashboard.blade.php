@extends('layouts.app')

@section('title', __('portal.parent.title').' — '.config('app.name'))

@section('content')
@php($bnLocale = app()->getLocale() === 'bn')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ __('portal.parent.title') }}</h1>
        <p class="text-muted mb-0">
            {{ __('portal.parent.welcome') }}, {{ $user->profile?->full_name_en ?? $user->email ?? $user->phone }}.
        </p>
    </div>
</div>

@if ($children->isEmpty() && $notices->isEmpty())
    <div class="card erp-card">
        <div class="card-body text-center py-5">
            <p class="text-muted mb-0">{{ __('portal.parent.empty') }}</p>
        </div>
    </div>
@else
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card erp-card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('portal.parent.children_linked') }}</div>
                    <div class="fs-4 fw-semibold">{{ $children->count() }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card erp-card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('portal.self.balance') }}</div>
                    <div class="fs-4 fw-semibold {{ $children->sum('balance_poisha') > 0 ? 'text-danger' : '' }}">
                        {{ \App\Support\Money::format($children->sum('balance_poisha')) }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card erp-card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('portal.self.fees') }}</div>
                    <div class="fs-4 fw-semibold">{{ $children->sum('open_invoices') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card erp-card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('portal.self.notices') }}</div>
                    <div class="fs-4 fw-semibold">
                        {{ $unreadNotices }}
                        <span class="fs-6 text-muted fw-normal">{{ __('portal.self.unread') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($children->isNotEmpty())
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 text-muted text-uppercase mb-0">{{ __('portal.parent.my_children') }}</h2>
            <a href="{{ route('parent.children.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.parent.view_all') }}</a>
        </div>
        <div class="row g-3 mb-4">
            @foreach ($children->take(4) as $child)
                <div class="col-md-6 col-xl-3">
                    @include('parent.partials.child-summary', ['child' => $child])
                </div>
            @endforeach
        </div>
    @endif

    @if ($notices->isNotEmpty())
        <div class="card erp-card">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                <span class="fw-semibold">
                    {{ __('portal.self.notices') }}
                    @if ($unreadNotices > 0)
                        <span class="badge bg-danger ms-1">{{ $unreadNotices }} {{ __('portal.self.unread') }}</span>
                    @endif
                </span>
                <div class="d-flex gap-2">
                    <a href="{{ route('parent.notices.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.parent.view_all') }}</a>
                    @if ($unreadNotices > 0)
                        <form method="POST" action="{{ route('parent.notices.read') }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('portal.self.mark_all_read') }}</button>
                        </form>
                    @endif
                </div>
            </div>
            <ul class="list-group list-group-flush">
                @foreach ($notices as $recipient)
                    @php($notice = $recipient->notice)
                    <li class="list-group-item {{ $recipient->read_at ? '' : 'bg-light' }}">
                        <div class="fw-semibold {{ $recipient->read_at ? '' : 'text-dark' }}">
                            {{ $bnLocale && $notice->title_bn ? $notice->title_bn : $notice->title }}
                            @if (! $recipient->read_at)<span class="badge bg-primary ms-1" style="font-size:.65rem">{{ __('portal.self.new') }}</span>@endif
                        </div>
                        @if ($notice->body)
                            <div class="small text-muted">{{ \Illuminate\Support\Str::limit(strip_tags($notice->body), 140) }}</div>
                        @endif
                        <div class="small text-muted mt-1">
                            {{ $notice->published_at?->format('d M Y') }}
                            @if ($notice->campus) · {{ $bnLocale && $notice->campus->name_bn ? $notice->campus->name_bn : $notice->campus->name_en }}@endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
@endif
@endsection
