@extends('layouts.app')

@section('title', __('portal.parent.my_children').' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ __('portal.parent.my_children') }}</h1>
        <p class="text-muted mb-0">{{ __('portal.parent.children_subtitle') }}</p>
    </div>
</div>

@if ($children->isEmpty())
    <div class="card erp-card">
        <div class="card-body text-center py-5">
            <p class="text-muted mb-0">{{ __('portal.parent.no_children') }}</p>
        </div>
    </div>
@else
    <div class="row g-3">
        @foreach ($children as $child)
            <div class="col-md-6 col-xl-4">
                @include('parent.partials.child-summary', ['child' => $child])
            </div>
        @endforeach
    </div>
@endif
@endsection
