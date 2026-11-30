@extends('layouts.app')

@section('title', ($user ? 'Edit' : 'New').' user — '.config('app.name'))

@section('content')
@php($editing = $user !== null)
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $editing ? 'Edit user' : 'New user' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST"
                      action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}">
                    @csrf
                    @if ($editing) @method('PUT') @endif

                    <h2 class="h6 text-muted mt-2">Identity</h2>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Full name (English) *</label>
                            <input type="text" name="full_name_en" class="form-control" required maxlength="191"
                                   value="{{ old('full_name_en', $user?->profile?->full_name_en) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Full name (Bangla)</label>
                            <input type="text" name="full_name_bn" class="form-control" maxlength="191"
                                   value="{{ old('full_name_bn', $user?->profile?->full_name_bn) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" maxlength="30"
                                   value="{{ old('phone', $user?->phone) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" maxlength="191"
                                   value="{{ old('email', $user?->email) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Password {{ $editing ? '' : '*' }}</label>
                            <input type="password" name="password" class="form-control" autocomplete="new-password"
                                   {{ $editing ? '' : 'required' }}>
                            @if ($editing)
                                <div class="form-text">Leave blank to keep current password.</div>
                            @endif
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="">—</option>
                                @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('gender', $user?->profile?->gender) === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date of birth</label>
                            <input type="date" name="date_of_birth" class="form-control"
                                   value="{{ old('date_of_birth', $user?->profile?->date_of_birth?->toDateString()) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Preferred locale</label>
                            <select name="preferred_locale" class="form-select">
                                <option value="en" @selected(old('preferred_locale', $user?->profile?->preferred_locale ?? 'en') === 'en')>English</option>
                                <option value="bn" @selected(old('preferred_locale', $user?->profile?->preferred_locale) === 'bn')>বাংলা</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select name="status" class="form-select" required>
                                @foreach (['active' => 'Active', 'suspended' => 'Suspended', 'disabled' => 'Disabled'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $user?->status ?? 'active') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <h2 class="h6 text-muted mt-2">Roles</h2>
                    <div class="row g-2 mb-3">
                        @foreach ($roles as $role)
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="role_ids[]"
                                           value="{{ $role->id }}" id="role_{{ $role->id }}"
                                           @checked(in_array($role->id, old('role_ids', $user?->roles->pluck('id')->all() ?? [])))>
                                    <label class="form-check-label" for="role_{{ $role->id }}">
                                        {{ $role->name }} <code class="small">{{ $role->key }}</code>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <h2 class="h6 text-muted mt-2">Campus access</h2>
                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            @forelse ($campuses as $campus)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="campus_ids[]"
                                           value="{{ $campus->id }}" id="campus_{{ $campus->id }}"
                                           @checked(in_array($campus->id, old('campus_ids', $user?->campusAssignments->pluck('campus_id')->all() ?? [])))>
                                    <label class="form-check-label" for="campus_{{ $campus->id }}">
                                        {{ $campus->name_en }} <code class="small">{{ $campus->code }}</code>
                                    </label>
                                </div>
                            @empty
                                <p class="text-muted small">No campuses available in your scope.</p>
                            @endforelse
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Access level</label>
                            <select name="campus_access_level" class="form-select">
                                @foreach (['member' => 'Member', 'manager' => 'Manager', 'admin' => 'Admin'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('campus_access_level', 'member') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $editing ? 'Save changes' : 'Create user' }}
                        </button>
                        <a href="{{ $editing ? route('admin.users.show', $user) : route('admin.users.index') }}"
                           class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
