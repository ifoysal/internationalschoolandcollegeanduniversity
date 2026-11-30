@extends('layouts.app')

@section('title', __('portal.messaging.title').' — '.config('app.name'))

@section('content')
@php $canSend = auth()->user()->hasPermission('messaging.send'); @endphp
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">{{ __('portal.messaging.title') }}</h1>
</div>

@if (session('success'))
    <div class="alert alert-success py-2">{{ session('success') }}</div>
@endif
@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                @forelse($threads as $thread)
                    @php
                        $others = $thread->participants->where('user_id', '!=', auth()->id());
                        $names = $others->map(fn ($p) => $p->user ? ($p->user->profile?->full_name_en ?? $p->user->email) : '—')->implode(', ');
                        $last = $thread->messages->first();
                    @endphp
                    <a href="{{ route('admin.inbox.show', $thread) }}" class="d-flex align-items-center gap-3 px-3 py-3 text-decoration-none text-body border-bottom">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2">
                                <strong>{{ $thread->subject }}</strong>
                                @if(($unread[$thread->id] ?? 0) > 0)
                                    <span class="badge rounded-pill" style="background:var(--erp-teal)">{{ $unread[$thread->id] }}</span>
                                @endif
                            </div>
                            <small class="text-muted">{{ $names ?: __('portal.messaging.no_participants') }}</small>
                        </div>
                        <div class="text-end">
                            <small class="text-muted d-block">{{ $last?->created_at?->diffForHumans() }}</small>
                            <small class="text-muted text-truncate d-block" style="max-width:220px">{{ \Illuminate\Support\Str::limit($last?->body, 60) }}</small>
                        </div>
                    </a>
                @empty
                    <div class="p-4 text-muted text-center">{{ __('portal.messaging.empty') }}</div>
                @endforelse
            </div>
        </div>
        {{ $threads->links() }}
    </div>

    @if($canSend)
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">{{ __('portal.messaging.new_thread') }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.inbox.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">{{ __('portal.messaging.subject') }}</label>
                        <input type="text" name="subject" class="form-control form-control-sm" required maxlength="190">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">{{ __('portal.messaging.to') }}</label>
                        <select name="participant_ids[]" class="form-select form-select-sm" multiple size="6" required>
                            @foreach($users as $u)
                                <option value="{{ $u['id'] }}">{{ $u['name'] }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted">{{ __('portal.messaging.to_hint') }}</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">{{ __('portal.messaging.message') }}</label>
                        <textarea name="body" class="form-control form-control-sm" rows="3" required maxlength="10000"></textarea>
                    </div>
                    <button class="btn btn-sm btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ __('portal.messaging.send') }}</button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
