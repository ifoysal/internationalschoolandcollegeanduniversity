@extends('layouts.app')

@section('title', ($section ? 'Edit' : 'New').' section — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $section ? 'Edit section' : 'New section' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $section ? route('admin.sections.update', $section) : route('admin.sections.store') }}">
                    @csrf
                    @if ($section) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Class *</label>
                            <select class="form-select" name="class_id" required>
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}" @selected(old('class_id', $section?->class_id) === $class->id)>{{ $class->campus?->code ?? '' }} — {{ $class->name_en }} ({{ $class->program?->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Academic year *</label>
                            <select class="form-select" name="academic_year_id" required>
                                @foreach ($years as $year)
                                    <option value="{{ $year->id }}" @selected(old('academic_year_id', $section?->academic_year_id) === $year->id)>{{ $year->name }} ({{ $year->starts_on->toDateString() }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Section name *</label>
                            <input type="text" class="form-control" name="name" value="{{ old('name', $section?->name) }}" required maxlength="40" placeholder="A">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Shift</label>
                            <select class="form-select" name="shift_id">
                                <option value="">— None —</option>
                                @foreach ($shifts as $shift)
                                    <option value="{{ $shift->id }}" @selected(old('shift_id', $section?->shift_id) === $shift->id)>{{ $shift->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Room</label>
                            <select class="form-select" name="room_id">
                                <option value="">— None —</option>
                                @foreach ($rooms as $room)
                                    <option value="{{ $room->id }}" @selected(old('room_id', $section?->room_id) === $room->id)>{{ $room->building?->name }} / {{ $room->room_no }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Capacity</label>
                            <input type="number" class="form-control" name="capacity" value="{{ old('capacity', $section?->capacity) }}" min="1" max="500">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['active' => 'Active', 'inactive' => 'Inactive', 'archived' => 'Archived'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $section?->status ?? 'active') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $section ? 'Save changes' : 'Create section' }}
                        </button>
                        <a href="{{ route('admin.sections.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
