@extends('layouts.app')

@section('title', ($exam ? 'Edit' : 'New').' exam — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-1">{{ $exam ? 'Edit exam' : 'New exam' }}</h1>
                <p class="text-muted small mb-4">Session: {{ $session->name }} ({{ $session->campus?->name_en }})</p>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $exam ? route('admin.exams.update', [$session, $exam]) : route('admin.exams.store', $session) }}">
                    @csrf
                    @if ($exam) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Exam type *</label>
                            <select class="form-select" name="exam_type_id" required>
                                @foreach ($examTypes as $t)
                                    <option value="{{ $t->id }}" @selected(old('exam_type_id', $exam?->exam_type_id) === $t->id)>{{ $t->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name *</label>
                            <input type="text" class="form-control" name="name" value="{{ old('name', $exam?->name) }}" required maxlength="191" placeholder="e.g. Mathematics — Final">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Class</label>
                            <select class="form-select" name="class_id">
                                <option value="">— All / program-level —</option>
                                @foreach ($classes as $c)
                                    <option value="{{ $c->id }}" @selected(old('class_id', $exam?->class_id) === $c->id)>{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Required to generate candidates.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Program</label>
                            <select class="form-select" name="program_id">
                                <option value="">— None —</option>
                                @foreach ($programs as $p)
                                    <option value="{{ $p->id }}" @selected(old('program_id', $exam?->program_id) === $p->id)>{{ $p->code }} — {{ $p->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Assessment scheme</label>
                            <select class="form-select" name="scheme_id" id="scheme_id">
                                <option value="">— None —</option>
                                @foreach ($schemes as $s)
                                    <option value="{{ $s->id }}" @selected(old('scheme_id', $exam?->scheme_id) === $s->id)>{{ $s->name }} ({{ $s->components->count() }} components)</option>
                                @endforeach
                            </select>
                            <div class="form-text">Components are copied to each exam subject when added.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Grading scale version</label>
                            <select class="form-select" name="grading_scale_version_id">
                                <option value="">— Default —</option>
                                @foreach ($gradingScaleVersions as $v)
                                    <option value="{{ $v->id }}" @selected(old('grading_scale_version_id', $exam?->grading_scale_version_id) === $v->id)>{{ $v->gradingScale?->name }} v{{ $v->version }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['draft' => 'Draft', 'scheduled' => 'Scheduled', 'ongoing' => 'Ongoing', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $v => $label)
                                    <option value="{{ $v }}" @selected(old('status', $exam?->status ?? 'draft') === $v)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $exam ? 'Save changes' : 'Create exam' }}
                        </button>
                        <a href="{{ route('admin.exam-sessions.show', $session) }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
