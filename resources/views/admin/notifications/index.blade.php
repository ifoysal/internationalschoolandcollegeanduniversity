@extends('layouts.app')

@section('title', 'Notification templates — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('notifications.manage'); @endphp
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Notifications</h1>
    </x-slot>
    <a href="{{ route('admin.issued-documents.index') }}" class="btn btn-outline-secondary btn-sm">Documents</a>
</x-page-header>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card erp-card mb-3">
            <div class="card-header"><h2 class="h6 mb-0">Delivery log</h2></div>
            <div class="card-body py-2">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Channel</label>
                        <select class="form-select form-select-sm" name="channel">
                            <option value="">All</option>
                            @foreach (['in_app' => 'In-app', 'email' => 'Email', 'sms' => 'SMS'] as $v => $l)
                                <option value="{{ $v }}" @selected(request('channel') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Status</label>
                        <select class="form-select form-select-sm" name="status">
                            <option value="">All</option>
                            @foreach (['queued' => 'Queued', 'sent' => 'Sent', 'failed' => 'Failed', 'read' => 'Read'] as $v => $l)
                                <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100">Filter</button></div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>When</th><th>Channel</th><th>Template</th><th>User</th><th>Recipient</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($logs as $l)
                            <tr>
                                <td>{{ $l->created_at?->format('d M H:i') }}</td>
                                <td>{{ ucfirst(str_replace('_', '-', $l->channel)) }}</td>
                                <td><code class="small">{{ $l->template_key ?? '—' }}</code></td>
                                <td>{{ $l->user?->display_name ?? '—' }}</td>
                                <td class="small">{{ $l->recipient ?? '—' }}</td>
                                <td><span class="badge bg-{{ ['queued' => 'warning text-dark', 'sent' => 'success', 'failed' => 'danger', 'read' => 'info'][$l->status] ?? 'secondary' }}">{{ ucfirst($l->status) }}</span></td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="6">
                                No notifications logged yet.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages())
                <div class="card-body border-top">{{ $logs->links() }}</div>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card erp-card mb-3">
            <div class="card-header"><h2 class="h6 mb-0">Templates</h2></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Key</th><th>Channel</th><th>Locale</th><th>Scope</th></tr></thead>
                    <tbody>
                        @forelse ($templates as $t)
                            <tr>
                                <td><code>{{ $t->key }}</code></td>
                                <td>{{ $t->channel }}</td>
                                <td>{{ strtoupper($t->locale) }}</td>
                                <td>{{ $t->institution_id ? 'Institution' : 'Global' }}</td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="4">
                                No templates.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($canManage)
            <div class="card erp-card">
                <div class="card-header"><h2 class="h6 mb-0">Save template</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.notifications.templates.store') }}">
                        @csrf
                        <div class="row g-2 mb-2">
                            <div class="col-6"><input type="text" name="key" class="form-control" placeholder="Key (e.g. fee_reminder) *" required maxlength="60"></div>
                            <div class="col-3">
                                <select name="channel" class="form-select" required>
                                    @foreach (['in_app' => 'In-app', 'email' => 'Email', 'sms' => 'SMS'] as $v => $l)
                                        <option value="{{ $v }}">{{ $l }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-3">
                                <select name="locale" class="form-select" required>
                                    <option value="en">EN</option>
                                    <option value="bn">BN</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-2"><input type="text" name="subject" class="form-control" placeholder="Subject (email/sms optional)"></div>
                        <div class="mb-3"><textarea name="body" class="form-control" rows="4" placeholder="Body with {{placeholders}} *" required maxlength="10000"></textarea></div>
                        <button class="btn btn-sm btn-outline-primary">Save (upsert per key+channel+locale)</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
