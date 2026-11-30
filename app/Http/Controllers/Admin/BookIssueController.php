<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookIssueRequest;
use App\Http\Requests\Admin\BookReturnRequest;
use App\Models\BookCopy;
use App\Models\BookIssue;
use App\Models\Institution;
use App\Models\LibraryBranch;
use App\Models\LibraryFine;
use App\Models\LibraryMembership;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BookIssueController extends Controller
{
    public function index(): View
    {
        $issues = BookIssue::with(['copy.book', 'membership.branch', 'membership.student.user.profile', 'membership.user.profile'])
            ->when(request('status'), fn ($q, $status) => $q->where('status', $status))
            ->when(request('q'), fn ($q, $term) => $q->whereHas('copy', fn ($c) => $c->where('accession_no', 'like', "%{$term}%"))
                ->orWhereHas('membership', fn ($m) => $m->where('membership_no', 'like', "%{$term}%")))
            ->latest('issued_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.book-issues.index', compact('issues'));
    }

    public function create(): View
    {
        return view('admin.book-issues.form', [
            'issue' => null,
            'memberships' => LibraryMembership::with(['student.user.profile', 'user.profile', 'branch'])
                ->where('status', 'active')->orderBy('membership_no')->get(),
            'copies' => BookCopy::with('book', 'branch')
                ->where('status', 'available')->orderBy('accession_no')->get(),
        ]);
    }

    public function store(BookIssueRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $issue = DB::transaction(function () use ($data) {
            $copy = BookCopy::whereKey($data['book_copy_id'])->lockForUpdate()->firstOrFail();
            abort_unless($copy->status === 'available', 422, 'This copy is no longer available.');

            $issue = BookIssue::create($data + [
                'institution_id' => Institution::value('id'),
                'issued_by' => auth()->id(),
                'issued_at' => now(),
                'status' => 'issued',
            ]);

            $copy->update(['status' => 'issued']);

            return $issue;
        });

        Audit::record('book_issue.create', $issue, null, $issue->only(['book_copy_id', 'library_membership_id', 'due_at']), $issue->id);

        return redirect()->route('admin.book-issues.index')->with('status', 'Book issued.');
    }

    public function returnBook(BookReturnRequest $request, BookIssue $issue): RedirectResponse
    {
        abort_unless($issue->status === 'issued', 422, 'This issue is already closed.');

        $data = $request->validated();

        DB::transaction(function () use ($issue, $data) {
            $overdueDays = $issue->due_at->isPast()
                ? (int) $issue->due_at->copy()->startOfDay()->diffInDays(now()->startOfDay())
                : 0;
            $branch = $issue->membership?->branch;
            $finePoisha = $overdueDays > 0 ? $overdueDays * (int) ($branch?->fine_per_day_poisha ?? 0) : 0;

            \App\Models\BookReturn::create([
                'institution_id' => $issue->institution_id,
                'book_issue_id' => $issue->id,
                'book_copy_id' => $issue->book_copy_id,
                'library_membership_id' => $issue->library_membership_id,
                'returned_by' => auth()->id(),
                'returned_at' => now(),
                'condition_on_return' => $data['condition_on_return'] ?? null,
                'fine_poisha' => $finePoisha,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($finePoisha > 0) {
                LibraryFine::create([
                    'institution_id' => $issue->institution_id,
                    'library_membership_id' => $issue->library_membership_id,
                    'book_issue_id' => $issue->id,
                    'fine_type' => 'overdue',
                    'amount_poisha' => $finePoisha,
                    'status' => 'pending',
                    'reason' => "Overdue by {$overdueDays} day(s).",
                    'issued_by' => auth()->id(),
                ]);
            }

            $issue->update(['status' => 'returned', 'returned_at' => now()]);

            $issue->copy->update([
                'status' => ($data['condition_on_return'] ?? null) === 'damaged' ? 'damaged' : 'available',
                'condition' => $data['condition_on_return'] ?? $issue->copy->condition,
            ]);
        });

        Audit::record('book_issue.return', $issue->fresh(), null, ['status' => 'returned'], $issue->id);

        return redirect()->route('admin.book-issues.index')->with('status', 'Book returned.');
    }
}
