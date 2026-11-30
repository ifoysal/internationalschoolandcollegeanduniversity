@extends('layouts.app')

@section('title', $list->name.' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ $list->name }}</h1>
        <div class="text-muted small">
            {{ $session->name }} · {{ $list->circular?->program?->name_en ?? 'All circulars' }}
        </div>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <span class="badge text-bg-{{ $list->status === 'published' ? 'success' : 'secondary' }}">{{ ucfirst($list->status) }}</span>
        <a href="{{ route('admin.admission-sessions.show', $session) }}" class="btn btn-outline-secondary btn-sm">Back</a>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif

<div class="card erp-card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr>
                <th>Rank</th><th>Applicant</th><th>Program</th><th>Test marks</th><th>Interview</th><th>Status</th>
            </tr></thead>
            <tbody>
            @forelse ($list->items->sortBy('rank') as $item)
                @php $a = $item->application; @endphp
                <tr>
                    <td><span class="badge text-bg-primary">{{ $item->rank }}</span></td>
                    <td><a href="{{ route('admin.admission-applications.show', $a) }}">{{ $a?->applicant_name ?? '—' }}</a></td>
                    <td>{{ $a?->circular?->program?->name_en }}</td>
                    <td>{{ $a ? $a->testResults->sum('marks') : '—' }}</td>
                    <td>{{ $a ? $a->interviews->sum('score') : '—' }}</td>
                    <td><span class="badge text-bg-info">{{ $a ? ucfirst(str_replace('_', ' ', $a->status)) : '—' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No entries — generate the list first.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
