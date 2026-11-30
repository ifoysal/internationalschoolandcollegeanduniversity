@extends('layouts.app')

@section('title', __('portal.self.notices').' — '.config('app.name'))

@section('content')
@php($bnLocale = app()->getLocale() === 'bn')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ __('portal.self.notices') }}</h1>
        <p class="text-muted mb-0">{{ __('portal.parent.notices_subtitle') }}</p>
    </div>
    @php($unread = $notices->whereNull('read_at')->count())
    @if ($unread > 0)
        <form method="POST" action="{{ route('parent.notices.read') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('portal.self.mark_all_read') }}</button>
        </form>
    @endif
</div>

<div class="card erp-card">
    <ul class="list-group list-group-flush">
        @forelse ($notices as $recipient)
            @php($notice = $recipient->notice)
            <li class="list-group-item {{ $recipient->read_at ? '' : 'bg-light' }}">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-semibold {{ $recipient->read_at ? '' : 'text-dark' }}">
                            {{ $bnLocale && $notice->title_bn ? $notice->title_bn : $notice->title }}
                            @if (! $recipient->read_at)<span class="badge bg-primary ms-1" style="font-size:.65rem">{{ __('portal.self.new') }}</span>@endif
                        </div>
                        @if ($notice->body)
                            <div class="small text-muted">{{ \Illuminate\Support\Str::limit(strip_tags($notice->body), 200) }}</div>
                        @endif
                        <div class="small text-muted mt-1">
                            {{ $notice->published_at?->format('d M Y') }}
                            @if ($notice->campus) · {{ $bnLocale && $notice->campus->name_bn ? $notice->campus->name_bn : $notice->campus->name_en }}@endif
                        </div>
                    </div>
                </div>
            </li>
        @empty
            <li class="list-group-item text-center text-muted py-5">{{ __('portal.parent.no_notices') }}</li>
        @endforelse
    </ul>
</div>

@if ($notices->hasPages())
    <div class="mt-3">{{ $notices->links() }}</div>
@endif
@endsection
