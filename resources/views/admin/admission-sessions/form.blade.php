@extends('layouts.app')

@section('title', ($session ? 'Edit' : 'New').' admission session — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $session ? 'Edit admission session' : 'New admission session' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $session ? route('admin.admission-sessions.update', $session) : route('admin.admission-sessions.store') }}">
                    @csrf
                    @if ($session) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" class="form-control" required value="{{ old('name', $session?->name) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                @foreach (['draft', 'open', 'closed'] as $st)
                                    <option value="{{ $st }}" @selected(old('status', $session?->status ?? 'draft') === $st)>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Academic year</label>
                            <select name="academic_year_id" class="form-select" required>
                                @foreach ($years as $y)
                                    <option value="{{ $y->id }}" @selected(old('academic_year_id', $session?->academic_year_id) == $y->id)>{{ $y->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Campus</label>
                            <select name="campus_id" class="form-select" required>
                                @foreach ($campuses as $c)
                                    <option value="{{ $c->id }}" @selected(old('campus_id', $session?->campus_id) == $c->id)>{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Opens on</label>
                            <input type="date" name="opens_on" class="form-control" value="{{ old('opens_on', $session?->opens_on?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Closes on</label>
                            <input type="date" name="closes_on" class="form-control" value="{{ old('closes_on', $session?->closes_on?->format('Y-m-d')) }}">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save</button>
                        <a href="{{ route('admin.admission-sessions.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
