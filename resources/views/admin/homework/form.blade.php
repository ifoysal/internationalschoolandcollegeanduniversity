@extends('layouts.app')

@section('title', ($homework ? 'Edit' : 'New').' homework — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-header"><h1 class="h5 mb-0">{{ $homework ? 'Edit homework' : 'New homework' }}</h1></div>
            <div class="card-body">
                <form method="POST" action="{{ $homework ? route('admin.homework.update', $homework) : route('admin.homework.store') }}">
                    @csrf
                    @if ($homework) @method('PUT') @endif
                    <div class="mb-3">
                        <label class="form-label">Section *</label>
                        <select name="section_id" class="form-select" required>
                            <option value="">Select…</option>
                            @foreach ($sections as $s)
                                <option value="{{ $s->id }}" @selected(old('section_id', $homework?->section_id) === $s->id)>{{ $s->class?->name_en }} / {{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject *</label>
                        <select name="subject_id" class="form-select" required>
                            <option value="">Select…</option>
                            @foreach ($subjects as $s)
                                <option value="{{ $s->id }}" @selected(old('subject_id', $homework?->subject_id) === $s->id)>{{ $s->code }} — {{ $s->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Title *</label>
                        <input type="text" name="title" class="form-control" value="{{ old('title', $homework?->title) }}" required maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="4">{{ old('description', $homework?->description) }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Due date</label>
                        <input type="date" name="due_on" class="form-control" value="{{ old('due_on', $homework?->due_on?->toDateString()) }}">
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save</button>
                        <a href="{{ route('admin.homework.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
