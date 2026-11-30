@extends('layouts.app')

@section('title', 'Assessment schemes — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Assessment schemes</h1>
    @if(auth()->user()->hasPermission('curricula.manage'))
        <a href="{{ route('admin.assessment-schemes.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New scheme</a>
    @endif
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Name</th><th>Curriculum</th><th>Components</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($schemes as $scheme)
                    <tr>
                        <td>{{ $scheme->name }}</td>
                        <td>{{ $scheme->curriculumVersion ? $scheme->curriculumVersion->curriculum?->name_en.' '.$scheme->curriculumVersion->version : '—' }}</td>
                        <td>{{ $scheme->components->count() }}</td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('curricula.manage'))
                                <a href="{{ route('admin.assessment-schemes.edit', $scheme) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No assessment schemes found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($schemes->hasPages())
        <div class="card-body border-top">{{ $schemes->links() }}</div>
    @endif
</div>
@endsection
