@extends('layouts.app')

@section('title', ($hostel->exists ? 'Edit' : 'New').' hostel — '.config('app.name'))

@section('content')
<div class="row">
    <div class="col-lg-6">
        <h1 class="h4 mb-4">{{ $hostel->exists ? 'Edit hostel' : 'New hostel' }}</h1>
        <div class="card erp-card">
            <div class="card-body p-4">
                <form method="POST" action="{{ $hostel->exists ? route('admin.hostels.update', $hostel) : route('admin.hostels.store') }}">
                    @csrf
                    @if($hostel->exists) @method('PUT') @endif
                    <div class="row g-2 mb-2">
                        <div class="col-4"><input type="text" name="code" class="form-control" placeholder="Code *" value="{{ old('code', $hostel->code) }}" required maxlength="30"></div>
                        <div class="col-8">
                            <select name="type" class="form-select" required>
                                @foreach (['boys' => 'Boys', 'girls' => 'Girls', 'mixed' => 'Mixed', 'staff' => 'Staff'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('type', $hostel->type ?? 'mixed') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-2"><input type="text" name="name_en" class="form-control" placeholder="Name (English) *" value="{{ old('name_en', $hostel->name_en) }}" required maxlength="160"></div>
                    <div class="mb-2"><input type="text" name="name_bn" class="form-control" placeholder="Name (বাংলা)" value="{{ old('name_bn', $hostel->name_bn) }}" maxlength="160"></div>
                    <div class="mb-2">
                        <select name="campus_id" class="form-select">
                            <option value="">— Campus —</option>
                            @foreach ($campuses as $c)
                                <option value="{{ $c->id }}" @selected(old('campus_id', $hostel->campus_id) === $c->id)>{{ $c->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><input type="text" name="warden_name" class="form-control" placeholder="Warden name" value="{{ old('warden_name', $hostel->warden_name) }}" maxlength="120"></div>
                        <div class="col-6"><input type="text" name="warden_phone" class="form-control" placeholder="Warden phone" value="{{ old('warden_phone', $hostel->warden_phone) }}" maxlength="30"></div>
                    </div>
                    <div class="mb-2"><textarea name="address" class="form-control" rows="2" placeholder="Address">{{ old('address', $hostel->address) }}</textarea></div>
                    @if($hostel->exists)
                        <div class="mb-3">
                            <select name="status" class="form-select">
                                @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $hostel->status) === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <button class="btn btn-primary btn-sm" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save</button>
                    <a href="{{ $hostel->exists ? route('admin.hostels.show', $hostel) : route('admin.hostels.index') }}" class="btn btn-outline-secondary btn-sm">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
