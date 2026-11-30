@extends('layouts.public')

@section('title', 'Document verification — '.config('app.name'))

@section('content')
<div class="container py-5" style="max-width:640px">
    <div class="card shadow-sm">
        <div class="card-body p-4 text-center">
            @if($document && $valid)
                <div class="mb-3"><span class="badge bg-success fs-6">Valid document</span></div>
                <h1 class="h4">{{ \Illuminate\Support\Str::headline(str_replace('_', ' ', $document->document_type)) }}</h1>
                <p class="text-muted mb-1"><code>{{ $document->document_no }}</code></p>
                <table class="table table-sm mt-3 text-start">
                    <tbody>
                        <tr><th style="width:40%">Type</th><td>{{ str_replace('_', ' ', ucfirst($document->document_type)) }}</td></tr>
                        <tr><th>Issued on</th><td>{{ $document->issued_at?->format('d F Y') }}</td></tr>
                        @if($document->payload)
                            @foreach($document->payload as $k => $v)
                                @if($v)<tr><th>{{ ucfirst(str_replace('_', ' ', $k)) }}</th><td>{{ $v }}</td></tr>@endif
                            @endforeach
                        @endif
                    </tbody>
                </table>
            @elseif($document)
                <div class="mb-3"><span class="badge bg-danger fs-6">{{ ucfirst($document->status) }}</span></div>
                <h1 class="h5">Document {{ $document->document_no }}</h1>
                <p class="text-muted">This document has been {{ $document->status }} and is no longer valid.</p>
            @else
                <div class="mb-3"><span class="badge bg-secondary fs-6">Not found</span></div>
                <h1 class="h5">Document not found</h1>
                <p class="text-muted">No document matches this verification token.</p>
            @endif
        </div>
    </div>
</div>
@endsection
