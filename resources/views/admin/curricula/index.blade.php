@extends('layouts.app')

@section('title', 'Curricula — '.config('app.name'))

@section('content')
<h1 class="h4 mb-4">Curricula &amp; versions</h1>

@foreach ($curricula as $curriculum)
    <div class="card erp-card mb-3">
        <div class="card-body">
            <h2 class="h6 mb-3">{{ $curriculum->name_en }} <code class="text-muted">{{ $curriculum->code }}</code></h2>
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr><th>Version</th><th>Effective</th><th>Status</th><th>Subjects</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($curriculum->versions as $version)
                        <tr>
                            <td>{{ $version->version }}</td>
                            <td>{{ $version->effective_from?->toDateString() ?? '—' }} → {{ $version->effective_to?->toDateString() ?? '—' }}</td>
                            <td><span class="badge bg-{{ $version->status === 'published' ? 'success' : 'secondary' }}">{{ $version->status }}</span></td>
                            <td>{{ $version->subjects_count }}</td>
                            <td class="text-end">
                                <a href="{{ route('admin.curricula.show', $version) }}" class="btn btn-sm btn-outline-primary">Manage subjects</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">No versions defined.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endforeach
@endsection
