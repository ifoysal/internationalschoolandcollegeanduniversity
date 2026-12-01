@extends('layouts.app')

@section('title', 'Programs — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Programs</h1>
    </x-slot>
    @if(auth()->user()->hasPermission('programs.manage'))
        <a href="{{ route('admin.programs.create') }}" class="btn btn-primary">New program</a>
    @endif
</x-page-header>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Campus</th>
                    <th>Department</th>
                    <th>Level</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($programs as $program)
                    <tr>
                        <td><code>{{ $program->code }}</code></td>
                        <td>{{ $program->name_en }}</td>
                        <td>{{ $program->campus?->name_en }}</td>
                        <td>{{ $program->department?->name_en ?? '—' }}</td>
                        <td>{{ $program->educationLevel?->name_en ?? '—' }}</td>
                        <td><span class="badge bg-{{ $program->status === 'active' ? 'success' : 'secondary' }}">{{ $program->status }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('programs.manage'))
                                <a href="{{ route('admin.programs.edit', $program) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-table-empty :colspan="7">
                        No programs found.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($programs->hasPages())
        <div class="card-body border-top">{{ $programs->links() }}</div>
    @endif
</div>
@endsection
