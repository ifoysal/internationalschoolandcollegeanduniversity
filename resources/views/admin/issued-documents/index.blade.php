@extends('layouts.app')

@section('title', 'Issued documents — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('documents.manage'); @endphp
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Issued documents</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.notifications.index') }}" class="btn btn-outline-secondary btn-sm">Notifications</a>
        <a href="{{ route('admin.transcripts.index') }}" class="btn btn-outline-secondary btn-sm">Transcripts</a>
        <a href="{{ route('admin.documents.index') }}" class="btn btn-outline-secondary btn-sm">CMS documents</a>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card erp-card mb-3">
            <div class="card-body py-2">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Status</label>
                        <select class="form-select form-select-sm" name="status">
                            <option value="">All</option>
                            @foreach (['issued' => 'Issued', 'revoked' => 'Revoked', 'expired' => 'Expired'] as $v => $l)
                                <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Type</label>
                        <select class="form-select form-select-sm" name="type">
                            <option value="">All</option>
                            @foreach (['certificate', 'transcript', 'letter', 'id_card', 'other'] as $v)
                                <option value="{{ $v }}" @selected(request('type') === $v)>{{ str_replace('_', ' ', ucfirst($v)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100">Filter</button></div>
                </form>
            </div>
        </div>

        <div class="card erp-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Doc no</th><th>Type</th><th>Subject</th><th>Issued</th><th>By</th><th>Status</th><th>Verify</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($documents as $d)
                            <tr>
                                <td><code>{{ $d->document_no }}</code></td>
                                <td>{{ str_replace('_', ' ', ucfirst($d->document_type)) }}</td>
                                <td>{{ ucfirst($d->subject_type) }} <code class="small">{{ \Illuminate\Support\Str::limit($d->subject_id, 8) }}</code></td>
                                <td>{{ $d->issued_at?->format('d M Y') }}</td>
                                <td>{{ $d->issuer?->name_en ?? '—' }}</td>
                                <td><span class="badge bg-{{ ['issued' => 'success', 'revoked' => 'danger', 'expired' => 'secondary'][$d->status] ?? 'secondary' }}">{{ ucfirst($d->status) }}</span></td>
                                <td><a href="{{ route('public.documents.verify', $d->verification_token) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Verify</a></td>
                                <td class="text-end">
                                    @if($canManage && $d->status === 'issued')
                                        <form method="POST" action="{{ route('admin.issued-documents.revoke', $d) }}" class="d-inline" onsubmit="return confirm('Revoke this document? Verification will fail afterwards.')">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-danger">Revoke</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No documents issued.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($documents->hasPages())
                <div class="card-body border-top">{{ $documents->links() }}</div>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        @if($canManage)
            <div class="card erp-card mb-3">
                <div class="card-header"><h2 class="h6 mb-0">Issue document</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.issued-documents.store') }}">
                        @csrf
                        <div class="mb-2">
                            <select name="subject_type" class="form-select" id="doc_subject_type" required>
                                <option value="student">Student</option>
                                <option value="employee">Employee</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <select name="subject_id" class="form-select" required>
                                <option value="">— Select —</option>
                                <optgroup label="Students" id="grp_students">
                                    @foreach ($students as $s)
                                        <option value="{{ $s->id }}" data-type="student">{{ $s->student_no }} — {{ $s->user?->profile?->full_name_en ?? '' }}</option>
                                    @endforeach
                                </optgroup>
                                <optgroup label="Employees" id="grp_employees" style="display:none">
                                    @foreach ($employees as $e)
                                        <option value="{{ $e->id }}" data-type="employee">{{ $e->employee_no }} — {{ $e->user?->profile?->full_name_en ?? '' }}</option>
                                    @endforeach
                                </optgroup>
                            </select>
                        </div>
                        <div class="mb-2">
                            <select name="document_type" class="form-select" required>
                                @foreach (['certificate' => 'Certificate', 'transcript' => 'Transcript', 'letter' => 'Letter', 'id_card' => 'ID card', 'other' => 'Other'] as $v => $l)
                                    <option value="{{ $v }}">{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <select name="document_template_id" class="form-select">
                                <option value="">— Template (optional) —</option>
                                @foreach ($templates as $t)
                                    <option value="{{ $t->id }}">{{ $t->name_en }} ({{ $t->key }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3"><input type="date" name="issued_at" class="form-control" value="{{ now()->toDateString() }}"></div>
                        <button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Issue</button>
                    </form>
                </div>
            </div>

            <div class="card erp-card">
                <div class="card-header"><h2 class="h6 mb-0">New template</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.issued-documents.templates.store') }}">
                        @csrf
                        <div class="row g-2 mb-2">
                            <div class="col-6"><input type="text" name="key" class="form-control" placeholder="Key (e.g. bonafide) *" required maxlength="60"></div>
                            <div class="col-6">
                                <select name="document_type" class="form-select" required>
                                    @foreach (['certificate' => 'Certificate', 'transcript' => 'Transcript', 'letter' => 'Letter', 'id_card' => 'ID card', 'other' => 'Other'] as $v => $l)
                                        <option value="{{ $v }}">{{ $l }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-2"><input type="text" name="name_en" class="form-control" placeholder="Name (EN) *" required maxlength="160"></div>
                        <div class="mb-2"><input type="text" name="name_bn" class="form-control" placeholder="Name (BN)"></div>
                        <div class="mb-3"><textarea name="body" class="form-control" rows="4" placeholder="Body template with {{placeholders}}"></textarea></div>
                        <button class="btn btn-sm btn-outline-primary">Save template</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>

<script>
(function () {
    const typeSelect = document.getElementById('doc_subject_type');
    const subjectSelect = document.querySelector('select[name="subject_id"]');
    if (!typeSelect || !subjectSelect) return;
    typeSelect.addEventListener('change', function () {
        const want = this.value;
        subjectSelect.querySelectorAll('option[data-type]').forEach(function (o) {
            o.hidden = o.dataset.type !== want;
            o.disabled = o.dataset.type !== want;
        });
        subjectSelect.value = '';
    });
})();
</script>
@endsection
