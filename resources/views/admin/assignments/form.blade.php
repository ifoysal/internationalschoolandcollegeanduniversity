@extends('layouts.app')

@section('title', ($assignment ? 'Edit' : 'New').' assignment — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-header"><h1 class="h5 mb-0">{{ $assignment ? 'Edit assignment' : 'New assignment' }}</h1></div>
            <div class="card-body">
                <form method="POST" action="{{ $assignment ? route('admin.assignments.update', $assignment) : route('admin.assignments.store') }}">
                    @csrf
                    @if ($assignment) @method('PUT') @endif
                    <div class="mb-3">
                        <label class="form-label">Campus *</label>
                        <select name="campus_id" class="form-select" required>
                            <option value="">Select…</option>
                            @foreach ($campuses as $c)
                                <option value="{{ $c->id }}" @selected(old('campus_id', $assignment?->campus_id) === $c->id)>{{ $c->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Section *</label>
                        <select name="section_id" class="form-select" required>
                            <option value="">Select…</option>
                            @foreach ($sections as $s)
                                <option value="{{ $s->id }}" @selected(old('section_id', $assignment?->section_id) === $s->id)>{{ $s->class?->name_en }} / {{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject *</label>
                        <select name="subject_id" class="form-select" required>
                            <option value="">Select…</option>
                            @foreach ($subjects as $s)
                                <option value="{{ $s->id }}" @selected(old('subject_id', $assignment?->subject_id) === $s->id)>{{ $s->code }} — {{ $s->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Title *</label>
                        <input type="text" name="title" class="form-control" value="{{ old('title', $assignment?->title) }}" required maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="4">{{ old('description', $assignment?->description) }}</textarea>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Due date</label>
                            <input type="date" name="due_on" class="form-control" value="{{ old('due_on', $assignment?->due_on?->toDateString()) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Max marks</label>
                            <input type="number" step="0.01" min="0" name="max_marks" class="form-control" value="{{ old('max_marks', $assignment?->max_marks) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select name="status" class="form-select" required>
                                @foreach (['draft' => 'Draft', 'published' => 'Published', 'closed' => 'Closed'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $assignment?->status ?? 'draft') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save</button>
                        <a href="{{ route('admin.assignments.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
