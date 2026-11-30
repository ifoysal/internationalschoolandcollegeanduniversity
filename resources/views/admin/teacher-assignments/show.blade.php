@extends('layouts.app')

@section('title', 'Teacher assignment — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-0">{{ $assignment->employee?->user?->profile?->full_name_en ?? $assignment->employee?->employee_no ?? 'Teacher' }}</h1>
        <div class="text-muted small">
            {{ $assignment->class?->name_en }} / {{ $assignment->section?->name }} · {{ $assignment->subject?->name_en }}
            · {{ $assignment->academicYear?->name }} · {{ $assignment->campus?->name_en }}
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.teacher-assignments.index') }}" class="btn btn-outline-secondary">Back</a>
        @if(auth()->user()->hasPermission('teaching.manage'))
            <a href="{{ route('admin.teacher-assignments.edit', $assignment) }}" class="btn btn-outline-primary">Edit</a>
        @endif
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card erp-card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">Lesson plans</h2>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($lessonPlans as $plan)
                    <div class="list-group-item d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-semibold">{{ $plan->title }}
                                <span class="badge {{ $plan->status === 'published' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($plan->status) }}</span>
                            </div>
                            @if ($plan->description)<div class="small text-muted">{{ Str::limit($plan->description, 120) }}</div>@endif
                        </div>
                        @if(auth()->user()->hasPermission('teaching.manage'))
                            <form method="POST" action="{{ route('admin.teacher-assignments.lesson-plans.destroy', [$assignment, $plan]) }}" onsubmit="return confirm('Remove this lesson plan?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Remove</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="list-group-item text-muted">No lesson plans yet.</div>
                @endforelse
            </div>
            @if(auth()->user()->hasPermission('teaching.manage'))
                <div class="card-body border-top">
                    <form method="POST" action="{{ route('admin.teacher-assignments.lesson-plans.store', $assignment) }}" class="row g-2">
                        @csrf
                        <div class="col-md-5"><input type="text" name="title" class="form-control" placeholder="Title *" required maxlength="255"></div>
                        <div class="col-md-3">
                            <select name="status" class="form-select">
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                            </select>
                        </div>
                        <div class="col-md-4"><input type="text" name="description" class="form-control" placeholder="Description"></div>
                        <div class="col-12"><button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add lesson plan</button></div>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Teaching materials</h2></div>
            <div class="list-group list-group-flush">
                @forelse ($materials as $material)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <span class="fw-semibold">{{ $material->title }}</span>
                            @if ($material->type)<span class="badge bg-light text-dark border">{{ $material->type }}</span>@endif
                        </div>
                        @if(auth()->user()->hasPermission('teaching.manage'))
                            <form method="POST" action="{{ route('admin.teacher-assignments.materials.destroy', [$assignment, $material]) }}" onsubmit="return confirm('Remove this material?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Remove</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="list-group-item text-muted">No materials yet.</div>
                @endforelse
            </div>
            @if(auth()->user()->hasPermission('teaching.manage'))
                <div class="card-body border-top">
                    <form method="POST" action="{{ route('admin.teacher-assignments.materials.store', $assignment) }}" class="row g-2">
                        @csrf
                        <div class="col-md-7"><input type="text" name="title" class="form-control" placeholder="Title *" required maxlength="255"></div>
                        <div class="col-md-3"><input type="text" name="type" class="form-control" placeholder="Type (note, pdf…)"></div>
                        <div class="col-md-2"><button class="btn btn-sm btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add</button></div>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
