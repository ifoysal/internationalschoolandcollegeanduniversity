@extends('layouts.app')

@section('title', 'Internal notices — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('notices.manage'); @endphp
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Internal notices</h1>
    @if($canManage)
        <a href="{{ route('admin.notices.create') }}" class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New notice</a>
    @endif
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="card erp-card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Status</label>
                <select class="form-select form-select-sm" name="status">
                    <option value="">All</option>
                    @foreach (['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'] as $v => $l)
                        <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Audience</label>
                <select class="form-select form-select-sm" name="audience">
                    <option value="">All</option>
                    @foreach (['all' => 'Everyone', 'students' => 'Students', 'guardians' => 'Guardians', 'staff' => 'Staff'] as $v => $l)
                        <option value="{{ $v }}" @selected(request('audience') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100">Filter</button></div>
        </form>
    </div>
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Title</th><th>Audience</th><th>Campus</th><th>Recipients</th><th>Published</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($notices as $n)
                    <tr>
                        <td class="fw-semibold">{{ $n->title }} @if($n->title_bn)<span class="text-muted small">({{ $n->title_bn }})</span>@endif</td>
                        <td>{{ ucfirst($n->audience) }}</td>
                        <td>{{ $n->campus?->name_en ?? 'All campuses' }}</td>
                        <td>{{ $n->recipients_count }}</td>
                        <td>{{ $n->published_at?->format('d M Y H:i') ?? '—' }}</td>
                        <td><span class="badge bg-{{ ['draft' => 'secondary', 'published' => 'success', 'archived' => 'warning text-dark'][$n->status] ?? 'secondary' }}">{{ ucfirst($n->status) }}</span></td>
                        <td class="text-end">
                            @if($canManage)
                                @if($n->status === 'draft')
                                    <a href="{{ route('admin.notices.edit', $n) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                    <form method="POST" action="{{ route('admin.notices.publish', $n) }}" class="d-inline" onsubmit="return confirm('Publish to audience? Recipients cannot be changed after.')">
                                        @csrf
                                        <button class="btn btn-sm btn-success">Publish</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.notices.destroy', $n) }}" class="d-inline" onsubmit="return confirm('Delete draft?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">×</button>
                                    </form>
                                @elseif($n->status === 'published')
                                    <form method="POST" action="{{ route('admin.notices.archive', $n) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-warning">Archive</button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No notices.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($notices->hasPages())
        <div class="card-body border-top">{{ $notices->links() }}</div>
    @endif
</div>
@endsection
