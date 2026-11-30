@extends('layouts.app')

@section('title', 'Issue book — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">Issue book</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('admin.book-issues.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Member *</label>
                            <select class="form-select" name="library_membership_id" required>
                                <option value="">— Select member —</option>
                                @foreach ($memberships as $m)
                                    <option value="{{ $m->id }}" @selected(old('library_membership_id') === $m->id)>
                                        {{ $m->displayName() }} — {{ $m->membership_no }} ({{ $m->branch?->name_en }})
                                    </option>
                                @endforeach
                            </select>
                            @if ($memberships->isEmpty())<div class="form-text text-danger">No active memberships — create one first.</div>@endif
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Copy *</label>
                            <select class="form-select" name="book_copy_id" required>
                                <option value="">— Select available copy —</option>
                                @foreach ($copies as $copy)
                                    <option value="{{ $copy->id }}" @selected(old('book_copy_id') === $copy->id)>
                                        {{ $copy->book?->title_en }} — {{ $copy->accession_no }} ({{ $copy->branch?->name_en }})
                                    </option>
                                @endforeach
                            </select>
                            @if ($copies->isEmpty())<div class="form-text text-danger">No available copies — add copies to books first.</div>@endif
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Due date *</label>
                            <input type="datetime-local" class="form-control" name="due_at" value="{{ old('due_at', now()->addDays(14)->format('Y-m-d\TH:i')) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Notes</label>
                            <input type="text" class="form-control" name="notes" value="{{ old('notes') }}">
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Issue book</button>
                        <a href="{{ route('admin.book-issues.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
