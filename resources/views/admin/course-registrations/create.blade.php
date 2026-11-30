@extends('layouts.app')

@section('title', 'Register courses — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Register courses</h1>
    <a href="{{ route('admin.course-registrations.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<div class="card erp-card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-8">
                <label class="form-label small mb-1">Enrollment</label>
                <select name="enrollment_id" class="form-select" required onchange="this.form.submit()">
                    <option value="">Select enrollment…</option>
                    @foreach ($enrollments as $opt)
                        <option value="{{ $opt['id'] }}" @selected(request('enrollment_id') === $opt['id'])>{{ $opt['label'] }}</option>
                    @endforeach
                </select>
            </div>
            @if($enrollment)
                <div class="col-md-4">
                    <label class="form-label small mb-1">Term</label>
                    <select name="term_id" class="form-select" required onchange="this.form.submit()">
                        <option value="">Select term…</option>
                        @foreach ($terms as $term)
                            <option value="{{ $term->id }}" @selected((string) $termId === $term->id)>{{ $term->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </form>
    </div>
</div>

@if($enrollment && $termId && $subjects->isNotEmpty())
    <div class="card erp-card">
        <div class="card-body">
            <h2 class="h6 mb-3">Subjects — {{ $enrollment->student?->profile?->name_en }}</h2>
            <form method="POST" action="{{ route('admin.course-registrations.store') }}">
                @csrf
                <input type="hidden" name="enrollment_id" value="{{ $enrollment->id }}">
                <input type="hidden" name="term_id" value="{{ $termId }}">
                <div class="row">
                    @foreach ($subjects as $cs)
                        @php $sub = $cs->subject; @endphp
                        <div class="col-md-6">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="subject_ids[]" value="{{ $sub->id }}" id="sub-{{ $sub->id }}"
                                    @checked(in_array($sub->id, $registeredIds))>
                                <label class="form-check-label" for="sub-{{ $sub->id }}">
                                    {{ $sub->name_en }} <span class="text-muted small">({{ $sub->code }})</span>
                                    @if($cs->is_compulsory)<span class="badge bg-primary-subtle text-primary">compulsory</span>@endif
                                    <span class="text-muted small">{{ $cs->credit_hours }} cr</span>
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
                <button class="btn btn-primary mt-3" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save registrations</button>
            </form>
        </div>
    </div>
@elseif($enrollment && $termId)
    <div class="alert alert-info">No curriculum subjects found for this enrollment's curriculum version.</div>
@endif
@endsection
