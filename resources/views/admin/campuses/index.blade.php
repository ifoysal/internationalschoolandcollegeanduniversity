@extends('layouts.app')

@section('title', 'Campuses — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Campuses</h1>
    </x-slot>
    @can('create', \App\Models\Campus::class)
        <a href="{{ route('admin.campuses.create') }}" class="btn btn-primary">New campus</a>
    @endcan
</x-page-header>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Buildings / Rooms</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($campuses as $campus)
                    <tr>
                        <td><code>{{ $campus->code }}</code></td>
                        <td>{{ $campus->name_en }}</td>
                        <td>{{ ucfirst($campus->type) }}</td>
                        <td>{{ $campus->phone ?? '—' }}</td>
                        <td><span class="badge bg-{{ $campus->status === 'active' ? 'success' : 'secondary' }}">{{ $campus->status }}</span></td>
                        <td>{{ $campus->buildings->count() }} / {{ $campus->buildings->sum(fn ($b) => $b->rooms->count()) }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.campuses.show', $campus) }}" class="btn btn-sm btn-outline-primary">View</a>
                            @can('update', $campus)
                                <a href="{{ route('admin.campuses.edit', $campus) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <x-table-empty :colspan="7">
                        No campuses found.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($campuses->hasPages())
        <div class="card-body border-top">{{ $campuses->links() }}</div>
    @endif
</div>
@endsection
