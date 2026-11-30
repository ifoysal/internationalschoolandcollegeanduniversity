@extends('layouts.app')

@section('title', 'Dashboard — '.config('app.name'))

@section('content')
@php($ctx = $portalContext ?? null)
<div class="row g-4">
    <div class="col-12">
        <h1 class="h4 mb-1">Dashboard</h1>
        <p class="text-muted mb-0">
            Welcome, {{ $user->profile?->full_name_en ?? $user->email ?? $user->phone }}.
            @if ($ctx['grant'] ?? null)
                · {{ $ctx['grant']->role->name }}
                @if (($portalCampus ?? null))
                    · {{ $portalCampus->name_en }}
                @endif
            @endif
        </p>
        @if (($portalGrants ?? collect())->count() > 1)
            <a href="{{ route('portal.select') }}" class="btn btn-sm btn-outline-primary mt-2">
                {{ __('portal.topbar.switch_workspace') }}
            </a>
        @endif
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card erp-card h-100">
            <div class="card-body">
                <h2 class="h6 text-muted">Account</h2>
                <ul class="list-unstyled mb-0">
                    <li><strong>Phone:</strong> {{ $user->phone ?? '—' }}</li>
                    <li><strong>Email:</strong> {{ $user->email ?? '—' }}</li>
                    <li><strong>Status:</strong> {{ $user->status }}</li>
                    <li><strong>Locale:</strong> {{ $user->profile?->preferred_locale ?? 'en' }}</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card erp-card h-100">
            <div class="card-body">
                <h2 class="h6 text-muted">Roles</h2>
                @if ($user->roles->isEmpty())
                    <p class="text-muted mb-0">No roles assigned.</p>
                @else
                    <ul class="list-unstyled mb-0">
                        @foreach ($user->roles as $role)
                            <li>{{ $role->name }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card erp-card h-100">
            <div class="card-body">
                <h2 class="h6 text-muted">Permissions</h2>
                @php($perms = $user->roles->flatMap->permissions->pluck('key')->unique()->sort()->values())
                @if ($perms->isEmpty())
                    <p class="text-muted mb-0">No permissions.</p>
                @else
                    <p class="mb-0 small">{{ $perms->count() }} permission(s) granted.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
