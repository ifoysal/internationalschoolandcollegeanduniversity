@extends('layouts.app')

@section('title', $thread->subject.' — '.config('app.name'))

@section('content')
@php $canSend = auth()->user()->hasPermission('messaging.send'); @endphp
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="{{ route('admin.inbox.index') }}" class="text-muted small">&larr; {{ __('portal.messaging.title') }}</a>
        <h1 class="h5 mb-0 mt-1">{{ $thread->subject }}</h1>
        <small class="text-muted">
            {{ __('portal.messaging.participants') }}:
            {{ $thread->participants->map(fn ($p) => $p->user ? ($p->user->profile?->full_name_en ?? $p->user->email) : '—')->implode(', ') }}
        </small>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success py-2">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        @foreach($thread->messages as $msg)
            @php $mine = $msg->sender_id === auth()->id(); @endphp
            <div class="d-flex mb-3 {{ $mine ? 'justify-content-end' : '' }}">
                <div class="p-3 rounded {{ $mine ? 'text-white' : 'bg-light' }}" style="max-width:75%;{{ $mine ? 'background:var(--erp-teal)!important' : '' }}">
                    <div class="small {{ $mine ? 'text-white-50' : 'text-muted' }} mb-1">
                        {{ $msg->sender?->profile?->full_name_en ?? $msg->sender?->email ?? '—' }} · {{ $msg->created_at->format('d M Y, h:i A') }}
                    </div>
                    <div style="white-space:pre-wrap">{{ $msg->body }}</div>
                </div>
            </div>
        @endforeach
    </div>
</div>

@if($canSend)
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.inbox.reply', $thread) }}">
            @csrf
            <textarea name="body" class="form-control mb-2" rows="3" required maxlength="10000" placeholder="{{ __('portal.messaging.reply_placeholder') }}"></textarea>
            <button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ __('portal.messaging.reply') }}</button>
        </form>
    </div>
</div>
@endif
@endsection
