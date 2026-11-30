@extends('layouts.app')

@section('title', ucfirst($kind).' policy — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">New {{ $kind }} policy</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('admin.policies.store', $kind) }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Program *</label>
                        <select class="form-select" name="program_id" required>
                            <option value="">— Select —</option>
                            @foreach ($programs as $program)
                                <option value="{{ $program->id }}" @selected(old('program_id') === $program->id)>{{ $program->code }} — {{ $program->name_en }} ({{ $program->campus?->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" class="form-control" name="name" value="{{ old('name') }}" required maxlength="191" placeholder="{{ $kind === 'promotion' ? 'Standard promotion' : 'Degree requirement' }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Effective from</label>
                        <input type="date" class="form-control" name="effective_from" value="{{ old('effective_from') }}">
                    </div>

                    @if ($kind === 'promotion')
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Min attendance %</label>
                                <input type="number" step="0.01" min="0" max="100" class="form-control" name="min_attendance_pct" value="{{ old('min_attendance_pct') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Min GPA</label>
                                <input type="number" step="0.01" min="0" max="10" class="form-control" name="min_gpa" value="{{ old('min_gpa') }}">
                            </div>
                        </div>
                    @else
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Min CGPA</label>
                                <input type="number" step="0.01" min="0" max="10" class="form-control" name="min_cgpa" value="{{ old('min_cgpa') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Min credits</label>
                                <input type="number" min="0" max="1000" class="form-control" name="min_credits" value="{{ old('min_credits') }}">
                            </div>
                        </div>
                    @endif

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Create policy</button>
                        <a href="{{ route('admin.policies.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
