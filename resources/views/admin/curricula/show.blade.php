@extends('layouts.app')

@section('title', 'Curriculum '.$version->version.' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">{{ $version->curriculum?->name_en }} — version {{ $version->version }}</h1>
    <a href="{{ route('admin.curricula.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 mb-3">Mapped subjects ({{ $version->subjects->count() }})</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr><th>Code</th><th>Subject</th><th>Level</th><th>Compulsory</th><th>Credits</th><th>Full marks</th><th></th></tr>
                        </thead>
                        <tbody>
                            @forelse ($version->subjects->sortBy('subject.code') as $mapping)
                                <tr>
                                    <td><code>{{ $mapping->subject?->code }}</code></td>
                                    <td>{{ $mapping->subject?->name_en }}</td>
                                    <td>{{ $mapping->educationLevel?->name_en }}</td>
                                    <td>{{ $mapping->is_compulsory ? 'Yes' : 'No' }}</td>
                                    <td>{{ $mapping->credit_hours ?? '—' }}</td>
                                    <td>{{ $mapping->full_marks ?? '—' }}</td>
                                    <td class="text-end">
                                        @if(auth()->user()->hasPermission('curricula.manage'))
                                            <form method="POST" action="{{ route('admin.curricula.subjects.destroy', [$version, $mapping]) }}" onsubmit="return confirm('Remove this subject?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Remove</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-muted text-center py-3">No subjects mapped yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @if(auth()->user()->hasPermission('curricula.manage'))
    <div class="col-lg-5">
        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 mb-3">Add subject</h2>
                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif
                <form method="POST" action="{{ route('admin.curricula.subjects.store', $version) }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Subject *</label>
                        <select class="form-select" name="subject_id" required>
                            <option value="">— Select —</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}" @selected(old('subject_id') === $subject->id)>{{ $subject->code }} — {{ $subject->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Education level *</label>
                        <select class="form-select" name="education_level_id" required>
                            @foreach ($levels as $level)
                                <option value="{{ $level->id }}" @selected(old('education_level_id') === $level->id)>{{ $level->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label">Credit hours</label>
                            <input type="number" step="0.5" min="0" max="50" class="form-control" name="credit_hours" value="{{ old('credit_hours') }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Full marks</label>
                            <input type="number" step="0.01" min="0" max="1000" class="form-control" name="full_marks" value="{{ old('full_marks') }}">
                        </div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_compulsory" id="is_compulsory" value="1" @checked(old('is_compulsory', true))>
                        <label class="form-check-label" for="is_compulsory">Compulsory</label>
                    </div>
                    <button class="btn btn-primary btn-sm" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add subject</button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
