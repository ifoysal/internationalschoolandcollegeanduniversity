@extends('layouts.app')

@section('title', ($notice->exists ? 'Edit' : 'New').' notice — '.config('app.name'))

@section('content')
<div class="row">
    <div class="col-lg-7">
        <h1 class="h4 mb-4">{{ $notice->exists ? 'Edit notice' : 'New notice' }}</h1>
        <div class="card erp-card">
            <div class="card-body p-4">
                <form method="POST" action="{{ $notice->exists ? route('admin.notices.update', $notice) : route('admin.notices.store') }}">
                    @csrf
                    @if($notice->exists) @method('PUT') @endif
                    <div class="mb-2"><input type="text" name="title" class="form-control" placeholder="Title (English) *" value="{{ old('title', $notice->title) }}" required maxlength="200"></div>
                    <div class="mb-2"><input type="text" name="title_bn" class="form-control" placeholder="Title (বাংলা)" value="{{ old('title_bn', $notice->title_bn) }}" maxlength="200"></div>
                    <div class="mb-2"><textarea name="body" class="form-control" rows="6" placeholder="Body (English) *" required maxlength="10000">{{ old('body', $notice->body) }}</textarea></div>
                    <div class="mb-2"><textarea name="body_bn" class="form-control" rows="4" placeholder="Body (বাংলা)" maxlength="10000">{{ old('body_bn', $notice->body_bn) }}</textarea></div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <select name="audience" class="form-select" required>
                                @foreach (['all' => 'Everyone', 'students' => 'Students', 'guardians' => 'Guardians', 'staff' => 'Staff'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('audience', $notice->audience ?? 'all') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <select name="campus_id" class="form-select">
                                <option value="">— All campuses —</option>
                                @foreach ($campuses as $c)
                                    <option value="{{ $c->id }}" @selected(old('campus_id', $notice->campus_id) === $c->id)>{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <button class="btn btn-primary btn-sm" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save draft</button>
                    <a href="{{ route('admin.notices.index') }}" class="btn btn-outline-secondary btn-sm">Cancel</a>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="alert alert-info">
            <strong>How publishing works:</strong> when you publish, a recipient row is created for every matching user account
            (students, guardians with accounts, staff, or everyone). Campus filter limits staff/guardian audiences by enrollment campus.
            Published notices cannot be edited — archive instead.
        </div>
    </div>
</div>
@endsection
