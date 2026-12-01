{{-- Admin page header: consistent title/subtitle + action slot.
     Usage:
     <x-page-header>
         <x-slot name="heading"><h1 class="h4 mb-0">Title</h1><div class="text-muted small">Sub</div></x-slot>
         <a href="..." class="btn btn-primary">Action</a>
     </x-page-header>
--}}
@props([])
<div {{ $attributes->merge(['class' => 'd-flex justify-content-between align-items-center mb-4 flex-wrap gap-2']) }}>
    <div class="erp-page-header-text">{{ $heading ?? '' }}</div>
    @if (isset($slot) && trim($slot->toHtml()) !== '')
        <div class="erp-page-header-actions d-flex gap-2 flex-wrap align-items-center">{{ $slot }}</div>
    @endif
</div>
