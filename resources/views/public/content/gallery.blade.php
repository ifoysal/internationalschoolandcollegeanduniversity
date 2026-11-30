@extends('layouts.public')

@section('title', 'Gallery — '.($institution?->name_en ?? config('app.name')))
@section('meta_description', 'Photo galleries from our campuses and events.')

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">Home</a> / Gallery</div>
        <h1>Gallery</h1>
        <p class="mb-0 opacity-75">Moments from our campuses, events and student life.</p>
    </div>
</section>

<section class="site-section">
    <div class="container">
        <div class="row g-4">
            @forelse ($galleries as $gallery)
                <div class="col-md-6 col-lg-4">
                    <a href="{{ route('public.gallery.show', $gallery) }}" class="text-decoration-none">
                        <div class="site-card">
                            @php $cover = $gallery->coverImage; @endphp
                            @if ($cover)
                                <img src="{{ route('public.media.show', $cover) }}" class="card-img-top" alt="{{ $cover->alt_en }}" loading="lazy">
                            @else
                                <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height:180px">
                                    <span class="text-muted">{{ $gallery->items_count }} photo(s)</span>
                                </div>
                            @endif
                            <div class="card-body">
                                <h5 class="site-card-title mb-1">{{ app()->getLocale() === 'bn' && $gallery->title_bn ? $gallery->title_bn : $gallery->title_en }}</h5>
                                @if ($gallery->campus)<div class="small text-muted">{{ $gallery->campus->name_en }}</div>@endif
                                <div class="small text-muted mt-1">{{ $gallery->items_count }} photo(s)</div>
                            </div>
                        </div>
                    </a>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-5">No galleries published yet.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $galleries->links() }}</div>
    </div>
</section>
@endsection
