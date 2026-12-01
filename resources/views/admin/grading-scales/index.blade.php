@extends('layouts.app')

@section('title', 'Grading scales — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Grading scales</h1>
    </x-slot>
    @if(auth()->user()->hasPermission('curricula.manage'))
        <a href="{{ route('admin.grading-scales.create') }}" class="btn btn-primary">New scale</a>
    @endif
</x-page-header>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Name</th><th>Curriculum</th><th>Versions</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($scales as $scale)
                    <tr>
                        <td>{{ $scale->name }}</td>
                        <td>{{ $scale->curriculumVersion ? $scale->curriculumVersion->curriculum?->name_en.' '.$scale->curriculumVersion->version : '—' }}</td>
                        <td>{{ $scale->versions->count() }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.grading-scales.show', $scale) }}" class="btn btn-sm btn-outline-primary">Manage</a>
                        </td>
                    </tr>
                @empty
                    <x-table-empty :colspan="4">
                        No grading scales found.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
