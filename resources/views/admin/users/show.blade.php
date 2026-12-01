@extends('layouts.app')

@section('title', 'User — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <div>
            <h1 class="h4 mb-0">{{ $user->profile?->full_name_en ?? 'User' }}</h1>
            <p class="text-muted mb-0">
                {{ $user->phone ?? '—' }} · {{ $user->email ?? '—' }}
            </p>
        </div>
    </x-slot>
    <div class="d-flex gap-2">
        @can('update', $user)
            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-outline-secondary">Edit</a>
        @endcan
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-primary">All users</a>
    </div>
</x-page-header>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 text-muted">Profile</h2>
                <ul class="list-unstyled mb-0">
                    <li><strong>Bangla name:</strong> {{ $user->profile?->full_name_bn ?? '—' }}</li>
                    <li><strong>Gender:</strong> {{ $user->profile?->gender ?? '—' }}</li>
                    <li><strong>DOB:</strong> {{ $user->profile?->date_of_birth?->toDateString() ?? '—' }}</li>
                    <li><strong>Locale:</strong> {{ $user->profile?->preferred_locale ?? 'en' }}</li>
                    <li><strong>Status:</strong>
                        <span class="badge bg-{{ $user->status === 'active' ? 'success' : 'secondary' }}">{{ $user->status }}</span>
                    </li>
                    <li><strong>Must change password:</strong> {{ $user->must_change_password ? 'Yes' : 'No' }}</li>
                    <li><strong>Last login:</strong> {{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</li>
                    <li><strong>2FA:</strong> {{ $user->two_factor_secret ? 'Enabled' : 'Disabled' }}</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card erp-card mb-4">
            <div class="card-body">
                <h2 class="h6 text-muted">Roles</h2>
                @forelse ($user->roles as $role)
                    <div>{{ $role->name }} <code class="small">{{ $role->key }}</code></div>
                @empty
                    <p class="text-muted mb-0">No roles.</p>
                @endforelse
            </div>
        </div>

        <div class="card erp-card mb-4">
            <div class="card-body">
                <h2 class="h6 text-muted">Campus access</h2>
                @forelse ($user->campusAssignments as $assignment)
                    <div>{{ $assignment->campus->name_en }} — {{ $assignment->access_level }}</div>
                @empty
                    <p class="text-muted mb-0">No campus assignments.</p>
                @endforelse
            </div>
        </div>

        <div class="card erp-card mb-4">
            <div class="card-body">
                <h2 class="h6 text-muted">Recent logins</h2>
                <ul class="list-unstyled mb-0 small">
                    @forelse ($user->loginHistories as $entry)
                        <li>{{ $entry->logged_at->format('Y-m-d H:i') }} — {{ $entry->status }} {{ $entry->reason ? '(' . $entry->reason . ')' : '' }}</li>
                    @empty
                        <li class="text-muted">No login history.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        @if ($canManageSessions)
            <div class="card erp-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 text-muted mb-0">Active sessions</h2>
                        @if ($user->sessions->whereNull('revoked_at')->isNotEmpty())
                            <form method="POST" action="{{ route('admin.users.sessions.revoke-all', $user) }}"
                                  onsubmit="return confirm('Revoke all active sessions for this user?')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger">Revoke all</button>
                            </form>
                        @endif
                    </div>
                    <ul class="list-unstyled mb-0 small">
                        @forelse ($user->sessions as $session)
                            <li class="d-flex justify-content-between align-items-center border-bottom py-2">
                                <div>
                                    <div>{{ $session->device_name ?? 'Unknown device' }}</div>
                                    <div class="text-muted">
                                        {{ $session->ip ?? '—' }} ·
                                        last active {{ $session->last_activity_at?->diffForHumans() ?? '—' }}
                                    </div>
                                </div>
                                @if ($session->revoked_at)
                                    <span class="badge bg-secondary">Revoked</span>
                                @else
                                    <form method="POST"
                                          action="{{ route('admin.users.sessions.revoke', [$user, $session]) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Revoke</button>
                                    </form>
                                @endif
                            </li>
                        @empty
                            <li class="text-muted">No recorded sessions.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
