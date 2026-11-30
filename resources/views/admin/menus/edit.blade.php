@extends('layouts.app')

@section('title', 'Edit menu: '.$menu->name.' — '.config('app.name'))

@php
    $linkFields = function ($item = null) use ($pages, $routes) { return [$item, $pages, $routes]; };
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-0">{{ $menu->name }} <span class="badge bg-secondary">{{ $menu->location }}</span></h1>
        <a href="{{ route('admin.menus.index') }}" class="small">&larr; All menus</a>
    </div>
</div>

@if (session('status'))<div class="alert alert-success py-2">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif

<div class="card erp-card mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="width:60px">Order</th>
                    <th>Label (EN / BN)</th>
                    <th>Link</th>
                    <th>Target</th>
                    <th>Visible</th>
                    <th>Window</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($menu->items->whereNull('parent_id') as $item)
                    <tr>
                        <td>{{ $item->sort_order }}</td>
                        <td>
                            <div class="fw-semibold">{{ $item->label_en }}</div>
                            @if ($item->label_bn)<div class="small text-muted">{{ $item->label_bn }}</div>@endif
                        </td>
                        <td class="small">
                            @switch($item->link_type)
                                @case('route')<code>{{ $item->route_name }}</code>@break
                                @case('url')<code>{{ $item->url }}</code>@break
                                @case('page'){{ $item->page?->title_en ?? 'page' }} <code class="small">({{ $item->page?->slug }})</code>@break
                            @endswitch
                        </td>
                        <td>{{ $item->target }}</td>
                        <td>{!! $item->isCurrentlyVisible() ? '<span class="badge bg-success">yes</span>' : '<span class="badge bg-secondary">no</span>' !!}</td>
                        <td class="small">{{ $item->starts_at?->format('d M y') ?? '—' }} → {{ $item->ends_at?->format('d M y') ?? '∞' }}</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#edit-{{ $item->id }}">Edit</button>
                            <form method="POST" action="{{ route('admin.menus.items.destroy', [$menu, $item]) }}" class="d-inline" onsubmit="return confirm('Delete item and its children?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <tr class="collapse" id="edit-{{ $item->id }}">
                        <td colspan="7" class="bg-light">
                            <form method="POST" action="{{ route('admin.menus.items.update', [$menu, $item]) }}" class="row g-2 py-2">
                                @csrf @method('PUT')
                                @include('admin.menus._item-fields', ['item' => $item, 'pages' => $pages, 'routes' => $routes, 'menu' => $menu])
                                <div class="col-12"><button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save item</button></div>
                            </form>
                        </td>
                    </tr>
                    @foreach ($item->children as $child)
                        <tr class="table-light">
                            <td>{{ $child->sort_order }}</td>
                            <td class="ps-4">
                                <div class="fw-semibold">{{ $child->label_en }}</div>
                                @if ($child->label_bn)<div class="small text-muted">{{ $child->label_bn }}</div>@endif
                            </td>
                            <td class="small">
                                @switch($child->link_type)
                                    @case('route')<code>{{ $child->route_name }}</code>@break
                                    @case('url')<code>{{ $child->url }}</code>@break
                                    @case('page'){{ $child->page?->title_en ?? 'page' }}@break
                                @endswitch
                            </td>
                            <td>{{ $child->target }}</td>
                            <td>{!! $child->isCurrentlyVisible() ? '<span class="badge bg-success">yes</span>' : '<span class="badge bg-secondary">no</span>' !!}</td>
                            <td class="small">{{ $child->starts_at?->format('d M y') ?? '—' }} → {{ $child->ends_at?->format('d M y') ?? '∞' }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.menus.items.destroy', [$menu, $child]) }}" class="d-inline" onsubmit="return confirm('Delete item?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No items yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card erp-card">
    <div class="card-body">
        <h2 class="h6">Add menu item</h2>
        <form method="POST" action="{{ route('admin.menus.items.store', $menu) }}" class="row g-2">
            @csrf
            @include('admin.menus._item-fields', ['item' => null, 'pages' => $pages, 'routes' => $routes, 'menu' => $menu])
            <div class="col-12"><button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add item</button></div>
        </form>
    </div>
</div>
@endsection
