@extends('layouts.app')

@section('title', __('portal.teacher.classes_title').' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ __('portal.teacher.classes_title') }}</h1>
        <p class="text-muted mb-0">{{ __('portal.teacher.classes_subtitle') }}</p>
    </div>
    <a href="{{ route('teacher.attendance.index') }}" class="btn btn-primary">{{ __('portal.teacher.attendance_title') }}</a>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif

@if ($assignments->isEmpty())
    <div class="card erp-card">
        <div class="card-body text-center py-5">
            <p class="text-muted mb-0">{{ __('portal.teacher.no_assignments') }}</p>
        </div>
    </div>
@else
    <div class="card erp-card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('portal.teacher.class') }}</th>
                            <th>{{ __('portal.teacher.section') }}</th>
                            <th>{{ __('portal.teacher.subject') }}</th>
                            <th>{{ __('portal.teacher.year') }}</th>
                            <th>{{ __('portal.teacher.campus') }}</th>
                            <th class="text-center">{{ __('portal.teacher.students_count') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($assignments as $a)
                            <tr>
                                <td>{{ $a->class?->name_en ?? '—' }}</td>
                                <td>{{ $a->section?->name ?? '—' }}</td>
                                <td>{{ $a->subject?->name_en ?? __('portal.teacher.general_subject') }}</td>
                                <td>{{ $a->academicYear?->name ?? '—' }}</td>
                                <td>{{ $a->campus?->name_en ?? '—' }}</td>
                                <td class="text-center">{{ $counts[$a->section_id] ?? 0 }}</td>
                                <td class="text-end">
                                    <a href="{{ route('teacher.classes.show', $a) }}" class="btn btn-sm btn-outline-primary">{{ __('portal.teacher.view_class') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif
@endsection
