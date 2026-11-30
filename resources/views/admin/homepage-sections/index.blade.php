@extends('layouts.app')

@section('title', 'Homepage Sections — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Homepage Sections</h1>
    <a href="{{ route('admin.homepage-sections.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New section</a>
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="width:70px">Order</th>
                    <th>Type</th>
                    <th>Title</th>
                    <th>Source</th>
                    <th>Visible</th>
                    <th>Window</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sections as $section)
                    <tr>
                        <td>{{ $section->sort_order }}</td>
                        <td><span class="badge bg-secondary">{{ $section->type }}</span></td>
                        <td>
                            {{ $section->title_en ?? '—' }}
                            @if ($section->title_bn)<div class="small text-muted">{{ $section->title_bn }}</div>@endif
                        </td>
                        <td class="small">{{ $section->data_source }}</td>
                        <td>
                            @if ($section->isCurrentlyVisible())
                                <span class="badge bg-success">live</span>
                            @else
                                <span class="badge bg-secondary">hidden</span>
                            @endif
                        </td>
                        <td class="small">
                            {{ $section->starts_at?->format('d M y') ?? '—' }} → {{ $section->ends_at?->format('d M y') ?? '∞' }}
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.homepage-sections.edit', $section) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <form method="POST" action="{{ route('admin.homepage-sections.destroy', $section) }}" class="d-inline" onsubmit="return confirm('Delete this section?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No homepage sections yet — the default homepage layout is shown.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
