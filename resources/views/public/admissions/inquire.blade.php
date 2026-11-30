@extends('layouts.public')

@section('title', __('site.inquiry.title').' — '.($institution?->name_en ?? config('app.name')))

@section('meta_description', __('site.inquiry.subtitle'))

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">{{ __('site.nav.home') }}</a> / {{ __('site.inquiry.title') }}</div>
        <h1>{{ __('site.inquiry.title') }}</h1>
        <p class="mb-0 opacity-75">{{ __('site.inquiry.subtitle') }}</p>
    </div>
</section>

<section class="site-section">
    <div class="container">
        @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="site-card">
                    <div class="card-body p-4">
                        <form method="POST" action="{{ route('public.admissions.inquire.store') }}">
                            @csrf
                            <input type="text" name="website" class="d-none" tabindex="-1" autocomplete="off">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('site.inquiry.name') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required maxlength="120">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('site.inquiry.phone') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required maxlength="30">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('site.inquiry.email') }}</label>
                                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" maxlength="191">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('site.inquiry.guardian') }}</label>
                                    <input type="text" name="guardian_name" class="form-control" value="{{ old('guardian_name') }}" maxlength="120">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('site.inquiry.program') }}</label>
                                    <select name="program_id" class="form-select">
                                        <option value="">{{ __('site.inquiry.select_program') }}</option>
                                        @foreach($programs as $program)
                                            <option value="{{ $program->id }}" @selected(old('program_id', $selectedProgramId) === $program->id)>
                                                {{ app()->getLocale() === 'bn' && $program->name_bn ? $program->name_bn : $program->name_en }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('site.inquiry.campus') }}</label>
                                    <select name="campus_id" class="form-select">
                                        <option value="">{{ __('site.inquiry.select_campus') }}</option>
                                        @foreach($campuses as $campus)
                                            <option value="{{ $campus->id }}" @selected(old('campus_id') === $campus->id)>
                                                {{ app()->getLocale() === 'bn' && $campus->name_bn ? $campus->name_bn : $campus->name_en }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('site.inquiry.level') }}</label>
                                    <select name="education_level_id" class="form-select">
                                        <option value="">{{ __('site.inquiry.select_level') }}</option>
                                        @foreach($levels as $level)
                                            <option value="{{ $level->id }}" @selected(old('education_level_id') === $level->id)>{{ $level->name_en }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">{{ __('site.inquiry.message') }}</label>
                                    <textarea name="message" class="form-control" rows="4" maxlength="2000">{{ old('message') }}</textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">{{ __('site.inquiry.submit') }}</button>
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
