@extends('layouts.app')

@section('title', 'New invoice — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-header"><h1 class="h5 mb-0">New invoice from fee structure</h1></div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif
                <p class="text-muted small">Select an enrolled student and one of their assigned fee structures — invoice line items are generated automatically.</p>
                <form method="POST" action="{{ route('admin.invoices.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Enrollment *</label>
                        <select name="enrollment_id" id="enrollment_id" class="form-select" required>
                            <option value="">Select student…</option>
                            @foreach ($enrollments as $e)
                                <option value="{{ $e->id }}" data-assignments='@json($e->feeAssignments->whereNotNull("structure")->map(fn ($a) => ["id" => $a->id, "name" => $a->structure?->name]))'>
                                    {{ $e->student?->profile?->name_en ?? '—' }} — {{ $e->campus?->name_en }} ({{ $e->student?->student_no }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fee assignment *</label>
                        <select name="fee_assignment_id" id="fee_assignment_id" class="form-select" required>
                            <option value="">Select enrollment first…</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Due date</label>
                        <input type="date" name="due_date" class="form-control">
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Create draft invoice</button>
                        <a href="{{ route('admin.invoices.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('enrollment_id').addEventListener('change', function () {
    const sel = document.getElementById('fee_assignment_id');
    sel.innerHTML = '<option value="">Select…</option>';
    const opt = this.selectedOptions[0];
    if (!opt) return;
    let assignments = [];
    try { assignments = JSON.parse(opt.dataset.assignments || '[]'); } catch (e) {}
    assignments.forEach(a => {
        const o = document.createElement('option');
        o.value = a.id; o.textContent = a.name;
        sel.appendChild(o);
    });
});
</script>
@endsection
