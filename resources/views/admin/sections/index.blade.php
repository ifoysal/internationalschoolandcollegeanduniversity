@extends('layouts.app')

@section('title', 'Sections — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Sections</h1>
    </x-slot>
    @if(auth()->user()->hasPermission('classes.manage'))
        <a href="{{ route('admin.sections.create') }}" class="btn btn-primary">New section</a>
    @endif
</x-page-header>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Section</th>
                    <th>Class</th>
                    <th>Program</th>
                    <th>Academic year</th>
                    <th>Shift</th>
                    <th>Room</th>
                    <th>Capacity</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sections as $section)
                    <tr>
                        <td><strong>{{ $section->name }}</strong></td>
                        <td>{{ $section->class?->name_en }}</td>
                        <td>{{ $section->class?->program?->name_en ?? '—' }}</td>
                        <td>{{ $section->academicYear?->name }}</td>
                        <td>{{ $section->shift?->name ?? '—' }}</td>
                        <td>{{ $section->room ? $section->room->building?->name.' '.$section->room->room_no : '—' }}</td>
                        <td>{{ $section->capacity ?? '—' }}</td>
                        <td><span class="badge bg-{{ $section->status === 'active' ? 'success' : 'secondary' }}">{{ $section->status }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('classes.manage'))
                                <a href="{{ route('admin.sections.edit', $section) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-table-empty :colspan="9">
                        No sections found.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($sections->hasPages())
        <div class="card-body border-top">{{ $sections->links() }}</div>
    @endif
</div>
@endsection
