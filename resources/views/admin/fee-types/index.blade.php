@extends('layouts.app')

@section('title', 'Fee types — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Fee types &amp; categories</h1>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card erp-card mb-3">
            <div class="card-header"><h2 class="h6 mb-0">New category</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.fee-types.categories.store') }}">
                    @csrf
                    <div class="mb-2"><input type="text" name="name_en" class="form-control" placeholder="Name (EN) *" required maxlength="120"></div>
                    <div class="mb-2"><input type="text" name="name_bn" class="form-control" placeholder="Name (BN)"></div>
                    <button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add category</button>
                </form>
            </div>
        </div>
        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">New fee type</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.fee-types.store') }}">
                    @csrf
                    <div class="mb-2">
                        <select name="category_id" class="form-select">
                            <option value="">No category</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-5"><input type="text" name="code" class="form-control" placeholder="Code *" required maxlength="40"></div>
                        <div class="col-7"><input type="text" name="name_en" class="form-control" placeholder="Name (EN) *" required maxlength="160"></div>
                    </div>
                    <div class="mb-2"><input type="text" name="name_bn" class="form-control" placeholder="Name (BN)"></div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="is_recurring" value="1" id="rec">
                        <label class="form-check-label" for="rec">Recurring fee</label>
                    </div>
                    <button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add type</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        @foreach ($categories as $category)
            <div class="card erp-card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0">{{ $category->name_en }}</h2>
                    @if(auth()->user()->hasPermission('fees.manage'))
                        <form method="POST" action="{{ route('admin.fee-types.categories.destroy', $category) }}" onsubmit="return confirm('Delete category?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            @forelse ($category->types as $type)
                                <tr>
                                    <td style="width:120px"><code>{{ $type->code }}</code></td>
                                    <td>{{ $type->name_en }} @if($type->name_bn)<span class="text-muted small">({{ $type->name_bn }})</span>@endif
                                        @if($type->is_recurring)<span class="badge bg-info text-dark">recurring</span>@endif
                                    </td>
                                    <td><span class="badge {{ $type->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $type->status }}</span></td>
                                    <td class="text-end">
                                        @if(auth()->user()->hasPermission('fees.manage'))
                                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#edit-type-{{ $type->id }}">Edit</button>
                                            <form method="POST" action="{{ route('admin.fee-types.destroy', $type) }}" class="d-inline" onsubmit="return confirm('Delete this fee type?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="text-muted">No fee types in this category.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        @if ($uncategorized->isNotEmpty())
            <div class="card erp-card">
                <div class="card-header"><h2 class="h6 mb-0">Uncategorized</h2></div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            @foreach ($uncategorized as $type)
                                <tr>
                                    <td style="width:120px"><code>{{ $type->code }}</code></td>
                                    <td>{{ $type->name_en }}</td>
                                    <td><span class="badge {{ $type->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $type->status }}</span></td>
                                    <td class="text-end">
                                        @if(auth()->user()->hasPermission('fees.manage'))
                                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#edit-type-{{ $type->id }}">Edit</button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>

@foreach ($categories->flatMap->types->merge($uncategorized) as $type)
    <div class="modal fade" id="edit-type-{{ $type->id }}" tabindex="-1">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" action="{{ route('admin.fee-types.update', $type) }}">
                @csrf @method('PUT')
                <div class="modal-header"><h5 class="modal-title">Edit {{ $type->code }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select">
                            <option value="">No category</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}" @selected($type->category_id === $c->id)>{{ $c->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label">Name (EN)</label>
                        <input type="text" name="name_en" class="form-control" value="{{ $type->name_en }}" required maxlength="160"></div>
                    <div class="mb-2"><label class="form-label">Name (BN)</label>
                        <input type="text" name="name_bn" class="form-control" value="{{ $type->name_bn }}" maxlength="160"></div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="is_recurring" value="1" id="rec-{{ $type->id }}" @checked($type->is_recurring)>
                        <label class="form-check-label" for="rec-{{ $type->id }}">Recurring fee</label>
                    </div>
                    <div>
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" @selected($type->status === 'active')>Active</option>
                            <option value="inactive" @selected($type->status === 'inactive')>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection
