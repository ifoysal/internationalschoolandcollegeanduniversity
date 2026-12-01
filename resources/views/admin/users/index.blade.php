@extends('layouts.app')

@section('title', 'Users — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Users</h1>
    </x-slot>
    @can('create', \App\Models\User::class)
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary">New user</a>
    @endcan
</x-page-header>

<div class="card erp-card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control"
                   placeholder="Search name, phone, email…" style="max-width:360px">
            <button class="btn btn-outline-primary">Search</button>
        </form>
    </div>
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Roles</th>
                    <th>Campuses</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td>{{ $u->profile?->full_name_en ?? '—' }}</td>
                        <td>{{ $u->phone ?? '—' }}</td>
                        <td>{{ $u->email ?? '—' }}</td>
                        <td>{{ $u->roles->pluck('key')->join(', ') ?: '—' }}</td>
                        <td>{{ $u->campusAssignments->pluck('campus.code')->join(', ') ?: '—' }}</td>
                        <td><span class="badge bg-{{ $u->status === 'active' ? 'success' : 'secondary' }}">{{ $u->status }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('admin.users.show', $u) }}" class="btn btn-sm btn-outline-primary">View</a>
                            @can('update', $u)
                                <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <x-table-empty :colspan="7">
                        No users found.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($users->hasPages())
        <div class="card-body border-top">{{ $users->links() }}</div>
    @endif
</div>
@endsection
