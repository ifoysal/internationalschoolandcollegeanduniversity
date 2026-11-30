@extends('layouts.public')

@section('title', 'Contact Us — '.($institution?->name_en ?? config('app.name')))

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">Home</a> / Contact</div>
        <h1>Contact Us</h1>
        <p class="mb-0 opacity-75">We would love to hear from you. Reach out for admissions, information or support.</p>
    </div>
</section>

<section class="site-section">
    <div class="container">
        <div class="row g-4 mb-5">
            @forelse ($campuses as $campus)
                <div class="col-md-6 col-lg-4">
                    <div class="contact-tile">
                        <div class="icon">&#127961;</div>
                        <h6 class="fw-bold">{{ $campus->name_en }}</h6>
                        @if ($campus->name_bn)<div class="small text-muted mb-2">{{ $campus->name_bn }}</div>@endif
                        <p class="small text-muted mb-2">{{ $campus->address ?? 'Address available on request.' }}</p>
                        @if ($campus->phone)<p class="small mb-0">&#9742; {{ $campus->phone }}</p>@endif
                    </div>
                </div>
            @empty
                <div class="col-12 text-muted">No campus contact information available.</div>
            @endforelse
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="site-card">
                    <div class="card-body p-4">
                        <h3 class="h5 fw-bold mb-1" style="color:var(--site-navy)">Send Us a Message</h3>
                        <p class="text-muted small mb-4">Fill in the form below and our team will respond as soon as possible.</p>
                        <form method="POST" action="{{ route('public.contact.store') }}">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required maxlength="191">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" maxlength="30">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" maxlength="191">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Subject <span class="text-danger">*</span></label>
                                    <input type="text" name="subject" class="form-control" value="{{ old('subject') }}" required maxlength="191">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Message <span class="text-danger">*</span></label>
                                    <textarea name="message" class="form-control" rows="5" required maxlength="5000">{{ old('message') }}</textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-site-gold px-4">Send Message</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
