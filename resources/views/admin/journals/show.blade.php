@extends('layouts.app')

@section('title', 'Journal '.$entry->entry_no.' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <div>
            <h1 class="h4 mb-0">Journal <code>{{ $entry->entry_no }}</code></h1>
            <div class="text-muted small">
                {{ $entry->posted_on->toDateString() }} · {{ $entry->source_type ?? 'manual' }}
                · <span class="badge bg-success">{{ ucfirst($entry->status) }}</span>
            </div>
        </div>
    </x-slot>
    <a href="{{ route('admin.journals.index') }}" class="btn btn-outline-secondary">Back</a>
</x-page-header>

<div class="card erp-card mb-3">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-md-2">Memo</dt><dd class="col-md-10">{{ $entry->memo ?? '—' }}</dd>
            <dt class="col-md-2">Financial year</dt><dd class="col-md-10">{{ $entry->financialYear?->name ?? '—' }}</dd>
            <dt class="col-md-2">Posted by</dt><dd class="col-md-10">{{ $entry->postedBy?->display_name ?? '—' }} at {{ $entry->posted_at?->format('Y-m-d H:i') }}</dd>
        </dl>
    </div>
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Account</th><th>Campus</th><th>Memo</th><th class="text-end">Debit</th><th class="text-end">Credit</th></tr></thead>
            <tbody>
                @foreach ($entry->lines as $line)
                    <tr>
                        <td><code>{{ $line->account?->code }}</code> {{ $line->account?->name_en }}</td>
                        <td>{{ $line->campus?->name_en ?? '—' }}</td>
                        <td>{{ $line->memo ?? '—' }}</td>
                        <td class="text-end">{{ $line->debit_poisha > 0 ? \App\Support\Money::format($line->debit_poisha) : '—' }}</td>
                        <td class="text-end">{{ $line->credit_poisha > 0 ? \App\Support\Money::format($line->credit_poisha) : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="text-end">Totals</th>
                    <th class="text-end">{{ \App\Support\Money::format($entry->total_debit_poisha) }}</th>
                    <th class="text-end">{{ \App\Support\Money::format($entry->total_credit_poisha) }}</th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
