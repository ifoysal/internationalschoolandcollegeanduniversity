@extends('layouts.app')

@section('title', 'Contact Messages — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Contact Messages</h1>
    </x-slot>
</x-page-header>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>From</th>
                    <th>Subject</th>
                    <th>Message</th>
                    <th>Status</th>
                    <th>Received</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($messages as $message)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $message->name }}</div>
                            <div class="small text-muted">{{ $message->email ?? '—' }} {{ $message->phone ? '· '.$message->phone : '' }}</div>
                        </td>
                        <td>{{ $message->subject }}</td>
                        <td class="text-muted" style="max-width:320px">{{ Str::limit($message->message, 120) }}</td>
                        <td><span class="badge bg-{{ $message->status === 'new' ? 'primary' : ($message->status === 'closed' ? 'secondary' : 'success') }}">{{ $message->status }}</span></td>
                        <td>{{ $message->created_at->format('d M Y, h:i A') }}</td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('messages.manage'))
                                <form method="POST" action="{{ route('admin.messages.update', $message) }}" class="d-inline">
                                    @csrf @method('PUT')
                                    <select name="status" class="form-select form-select-sm d-inline-block" style="width:auto" onchange="this.form.submit()">
                                        @foreach (['new' => 'New', 'read' => 'Read', 'replied' => 'Replied', 'closed' => 'Closed'] as $v => $l)
                                            <option value="{{ $v }}" @selected($message->status === $v)>{{ $l }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-table-empty :colspan="6">
                        No messages yet.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($messages->hasPages())
        <div class="card-body border-top">{{ $messages->links() }}</div>
    @endif
</div>
@endsection
