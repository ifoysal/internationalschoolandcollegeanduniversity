{{-- Status badge with canonical color resolution.
     <x-status-badge :status="$item->status" />
     <x-status-badge status="draft" label="Draft" />
     <x-status-badge :status="$doc->status" color="success" />  {{-- domain override --}}
--}}
@props(['status' => null, 'label' => null, 'color' => null])
@php
    $badgeColor = $color ?? \App\Support\StatusColor::for($status);
    $badgeLabel = $label ?? $status;
@endphp
<span {{ $attributes->merge(['class' => 'badge text-bg-'.$badgeColor]) }}>{{ $badgeLabel }}</span>
