@extends('layouts.app')

@section('title', $examinationSession->name.' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <div>
            <h1 class="h4 mb-0">{{ $examinationSession->name }}</h1>
            <div class="text-muted small">
                {{ $examinationSession->campus?->name_en }} · {{ $examinationSession->academicYear?->name }} · {{ $examinationSession->term?->name }}
                <span class="badge {{ $examinationSession->status === 'open' ? 'bg-success' : ($examinationSession->status === 'draft' ? 'bg-warning text-dark' : 'bg-secondary') }}">{{ $examinationSession->status }}</span>
            </div>
        </div>
    </x-slot>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.exam-sessions.index') }}" class="btn btn-outline-secondary">Back</a>
        @if(auth()->user()->hasPermission('exams.manage'))
            <a href="{{ route('admin.exam-sessions.edit', $examinationSession) }}" class="btn btn-outline-secondary">Edit session</a>
            <a href="{{ route('admin.exams.create', $examinationSession) }}" class="btn btn-primary">New exam</a>
        @endif
    </div>
</x-page-header>

<div class="card erp-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Exam</th>
                        <th>Type</th>
                        <th>Class</th>
                        <th>Subjects</th>
                        <th>Candidates</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($examinationSession->exams as $exam)
                        <tr>
                            <td>{{ $exam->name }}</td>
                            <td>{{ $exam->examType?->name_en }}</td>
                            <td>{{ $exam->class?->name_en ?? ($exam->program?->name_en ?? '—') }}</td>
                            <td>{{ $exam->subjects->count() }}</td>
                            <td>{{ $exam->candidates->count() }}</td>
                            <td><span class="badge bg-secondary">{{ $exam->status }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('admin.exams.show', [$examinationSession, $exam]) }}" class="btn btn-sm btn-outline-secondary">Open</a>
                                @if(auth()->user()->hasPermission('exams.manage'))
                                    <a href="{{ route('admin.exams.edit', [$examinationSession, $exam]) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <x-table-empty :colspan="7">
                            No exams in this session yet.
                        </x-table-empty>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
