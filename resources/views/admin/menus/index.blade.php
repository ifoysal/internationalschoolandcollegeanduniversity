@extends('layouts.app')

@section('title', 'Website Menus — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Website Menus</h1>
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Location</th><th>Name</th><th>Items</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($menus as $menu)
                    <tr>
                        <td><span class="badge bg-secondary">{{ $menu->location }}</span></td>
                        <td>{{ $menu->name }}</td>
                        <td>{{ $menu->items_count }}</td>
                        <td><span class="badge bg-{{ $menu->is_active ? 'success' : 'secondary' }}">{{ $menu->is_active ? 'active' : 'inactive' }}</span></td>
                        <td class="text-end"><a href="{{ route('admin.menus.edit', $menu) }}" class="btn btn-sm btn-outline-secondary">Manage items</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No menus yet. Create the <code>header</code> and <code>footer</code> menus to drive public navigation.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card erp-card mt-3">
    <div class="card-body">
        <h2 class="h6">Create a menu</h2>
        <form method="POST" action="{{ route('admin.menus.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-3">
                <label class="form-label">Location</label>
                <select class="form-select" name="location" required>
                    @foreach (['header' => 'Header', 'footer' => 'Footer', 'utility' => 'Utility', 'mobile' => 'Mobile'] as $v => $l)
                        <option value="{{ $v }}">{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label">Name</label>
                <input type="text" class="form-control" name="name" required>
            </div>
            <div class="col-md-4">
                <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Create menu</button>
            </div>
        </form>
        <p class="small text-muted mt-2 mb-0">Menu creation requires the <code>website.menus.manage</code> permission. Locations: header, footer, utility, mobile.</p>
    </div>
</div>
@endsection
