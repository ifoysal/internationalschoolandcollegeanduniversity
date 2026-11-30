@extends('layouts.app')

@section('title', ($faq ? 'Edit' : 'New').' FAQ — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $faq ? 'Edit FAQ' : 'New FAQ' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $faq ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}">
                    @csrf
                    @if ($faq) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Question (English) *</label>
                            <input type="text" class="form-control" name="question_en" value="{{ old('question_en', $faq?->question_en) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $faq?->status ?? 'published') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Question (বাংলা)</label>
                            <input type="text" class="form-control" name="question_bn" value="{{ old('question_bn', $faq?->question_bn) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Scope</label>
                            <input type="text" class="form-control" name="scope_type" value="{{ old('scope_type', $faq?->scope_type ?? 'global') }}" placeholder="global, admissions…">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Answer (English) *</label>
                            <textarea class="form-control" name="answer_en" rows="6" required>{{ old('answer_en', $faq?->answer_en) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Answer (বাংলা)</label>
                            <textarea class="form-control" name="answer_bn" rows="6">{{ old('answer_bn', $faq?->answer_bn) }}</textarea>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Sort order</label>
                            <input type="number" class="form-control" name="sort_order" value="{{ old('sort_order', $faq?->sort_order ?? 0) }}" min="0">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input" name="is_visible" value="1" id="vis" @checked(old('is_visible', $faq?->is_visible ?? true))>
                                <label class="form-check-label" for="vis">Visible on site</label>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save FAQ</button>
                        <a href="{{ route('admin.faqs.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
