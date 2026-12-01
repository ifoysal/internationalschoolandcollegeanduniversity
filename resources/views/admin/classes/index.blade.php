@extends('layouts.app')

@section('title', 'Classes — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Classes</h1>
    </x-slot>
    @if(auth()->user()->hasPermission('classes.manage'))
        <a href="{{ route('admin.classes.create') }}" class="btn btn-primary">New class</a>
    @endif
</x-page-header>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Class</th>
                    <th>Program</th>
                    <th>Campus</th>
                    <th>Level</th>
                    <th>Seq</th>
                    <th>Sections</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($classes as $class)
                    <tr>
                        <td>{{ $class->name_en }}</td>
                        <td>{{ $class->program?->name_en ?? '—' }}</td>
                        <td>{{ $class->campus?->name_en }}</td>
                        <td>{{ $class->educationLevel?->name_en ?? '—' }}</td>
                        <td>{{ $class->sequence }}</td>
                        <td>{{ $class->sections->count() }}</td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('classes.manage'))
                                <a href="{{ route('admin.classes.edit', $class) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-table-empty :colspan="7">
                        No classes found.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($classes->hasPages())
        <div class="card-body border-top">{{ $classes->links() }}</div>
    @endif
</div>
@endsection
