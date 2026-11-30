@extends('layouts.app')

@section('title', __('portal.select.title').' — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <h1 class="h4 mb-1">{{ __('portal.select.title') }}</h1>
        <p class="text-muted">{{ __('portal.select.subtitle') }}</p>

        <div class="row g-3 mt-2">
            @foreach ($portals as $entry)
                @php($isCurrent = $currentGrantId === $entry['grant']->id)
                <div class="col-md-6">
                    <div class="card erp-card h-100 {{ $isCurrent ? 'border-primary' : '' }}">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start">
                                <h2 class="h6 mb-1">
                                    {{ app()->getLocale() === 'bn' && $entry['role']->name_bn ? $entry['role']->name_bn : $entry['role']->name }}
                                </h2>
                                @if ($isCurrent)
                                    <span class="badge bg-primary">{{ __('portal.select.current') }}</span>
                                @endif
                            </div>
                            <p class="text-muted small mb-2">
                                {{ __('portal.select.role') }}: {{ $entry['role']->name }}
                                @if ($entry['campus'])
                                    · {{ __('portal.select.campus') }}: {{ $entry['campus']->name_en }}
                                @endif
                            </p>
                            <form method="POST" action="{{ route('portal.switch') }}" class="mt-auto">
                                @csrf
                                <input type="hidden" name="user_role_id" value="{{ $entry['grant']->id }}">
                                <button type="submit" class="btn btn-sm {{ $isCurrent ? 'btn-outline-primary' : 'btn-primary' }} w-100">
                                    {{ __('portal.select.open') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
