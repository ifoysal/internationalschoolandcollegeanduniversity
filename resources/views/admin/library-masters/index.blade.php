@extends('layouts.app')

@section('title', 'Library Masters — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('library.manage'); @endphp
<h1 class="h4 mb-4">Library — Masters</h1>

<div class="row g-4">
    {{-- Branches --}}
    <div class="col-lg-6">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Branches ({{ $branches->count() }})</h2>
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Code</th><th>Name</th><th>Campus</th><th>Fine/day</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($branches as $branch)
                                <tr>
                                    <td>{{ $branch->code }} @if($branch->is_main)<span class="badge bg-primary">main</span>@endif</td>
                                    <td>{{ $branch->name_en }}@if($branch->name_bn)<div class="small text-muted">{{ $branch->name_bn }}</div>@endif</td>
                                    <td>{{ $branch->campus?->name_en ?? '—' }}</td>
                                    <td>{{ \App\Support\Money::format($branch->fine_per_day_poisha) }}</td>
                                    <td class="text-end">
                                        @if ($canManage)
                                            <form method="POST" action="{{ route('admin.library-branches.destroy', $branch) }}" class="d-inline" onsubmit="return confirm('Delete this branch?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">No branches yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($canManage)
                <form method="POST" action="{{ route('admin.library-masters.branches.store') }}" class="row g-2">
                    @csrf
                    <div class="col-4"><input type="text" class="form-control form-control-sm" name="code" placeholder="Code *" required></div>
                    <div class="col-8"><input type="text" class="form-control form-control-sm" name="name_en" placeholder="Name (EN) *" required></div>
                    <div class="col-6"><input type="text" class="form-control form-control-sm" name="name_bn" placeholder="Name (BN)"></div>
                    <div class="col-6">
                        <select class="form-select form-select-sm" name="campus_id">
                            <option value="">— Campus —</option>
                            @foreach ($campuses as $campus)
                                <option value="{{ $campus->id }}">{{ $campus->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-4"><input type="number" class="form-control form-control-sm" name="fine_per_day" placeholder="Fine/day (BDT)" min="0" step="0.01"></div>
                    <div class="col-4 form-check ms-2 mt-2"><input class="form-check-input" type="checkbox" name="is_main" value="1" id="is_main"><label class="form-check-label small" for="is_main">Main branch</label></div>
                    <div class="col-4"><button class="btn btn-sm btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add branch</button></div>
                </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Categories --}}
    <div class="col-lg-6">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Categories ({{ $categories->count() }})</h2>
                <div class="table-responsive mb-3" style="max-height:260px;overflow:auto">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            @forelse ($categories as $category)
                                <tr>
                                    <td>@if($category->parent_id) &nbsp;&nbsp;↳ @endif {{ $category->name_en }}@if($category->name_bn)<div class="small text-muted">{{ $category->name_bn }}</div>@endif</td>
                                    <td class="text-end">
                                        @if ($canManage)
                                            <form method="POST" action="{{ route('admin.book-categories.destroy', $category) }}" class="d-inline" onsubmit="return confirm('Delete this category?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-3">No categories yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($canManage)
                <form method="POST" action="{{ route('admin.library-masters.categories.store') }}" class="row g-2">
                    @csrf
                    <div class="col-5"><input type="text" class="form-control form-control-sm" name="name_en" placeholder="Name (EN) *" required></div>
                    <div class="col-4"><input type="text" class="form-control form-control-sm" name="name_bn" placeholder="Name (BN)"></div>
                    <div class="col-3">
                        <select class="form-select form-select-sm" name="parent_id">
                            <option value="">— Parent —</option>
                            @foreach ($categories->whereNull('parent_id') as $parent)
                                <option value="{{ $parent->id }}">{{ $parent->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12"><button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add category</button></div>
                </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Authors --}}
    <div class="col-lg-6">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Authors ({{ $authors->count() }})</h2>
                <div class="table-responsive mb-3" style="max-height:260px;overflow:auto">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            @forelse ($authors as $author)
                                <tr>
                                    <td>{{ $author->name }}@if($author->name_bn)<div class="small text-muted">{{ $author->name_bn }}</div>@endif</td>
                                    <td class="text-end">
                                        @if ($canManage)
                                            <form method="POST" action="{{ route('admin.book-authors.destroy', $author) }}" class="d-inline" onsubmit="return confirm('Delete this author?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-3">No authors yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($canManage)
                <form method="POST" action="{{ route('admin.library-masters.authors.store') }}" class="row g-2">
                    @csrf
                    <div class="col-5"><input type="text" class="form-control form-control-sm" name="name" placeholder="Name *" required></div>
                    <div class="col-4"><input type="text" class="form-control form-control-sm" name="name_bn" placeholder="Name (BN)"></div>
                    <div class="col-3"><button class="btn btn-sm btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add</button></div>
                </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Publishers --}}
    <div class="col-lg-6">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Publishers ({{ $publishers->count() }})</h2>
                <div class="table-responsive mb-3" style="max-height:260px;overflow:auto">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            @forelse ($publishers as $publisher)
                                <tr>
                                    <td>{{ $publisher->name }}@if($publisher->name_bn)<div class="small text-muted">{{ $publisher->name_bn }}</div>@endif</td>
                                    <td class="text-end">
                                        @if ($canManage)
                                            <form method="POST" action="{{ route('admin.book-publishers.destroy', $publisher) }}" class="d-inline" onsubmit="return confirm('Delete this publisher?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-3">No publishers yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($canManage)
                <form method="POST" action="{{ route('admin.library-masters.publishers.store') }}" class="row g-2">
                    @csrf
                    <div class="col-5"><input type="text" class="form-control form-control-sm" name="name" placeholder="Name *" required></div>
                    <div class="col-4"><input type="text" class="form-control form-control-sm" name="name_bn" placeholder="Name (BN)"></div>
                    <div class="col-3"><button class="btn btn-sm btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add</button></div>
                </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
