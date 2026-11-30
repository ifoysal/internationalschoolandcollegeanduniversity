<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LibraryFineRequest;
use App\Models\Institution;
use App\Models\LibraryFine;
use App\Models\LibraryMembership;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LibraryFineController extends Controller
{
    public function index(): View
    {
        $fines = LibraryFine::with(['membership.student.user.profile', 'membership.user.profile', 'issue.copy.book', 'issue'])
            ->when(request('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.library-fines.index', [
            'fines' => $fines,
            'memberships' => LibraryMembership::with(['student.user.profile', 'user.profile'])->where('status', 'active')->orderBy('membership_no')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'library_membership_id' => ['required', 'exists:library_memberships,id'],
            'book_issue_id' => ['nullable', 'exists:book_issues,id'],
            'fine_type' => ['required', Rule::in(['overdue', 'damage', 'lost', 'other'])],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $fine = LibraryFine::create([
            'institution_id' => Institution::value('id'),
            'library_membership_id' => $data['library_membership_id'],
            'book_issue_id' => $data['book_issue_id'] ?? null,
            'fine_type' => $data['fine_type'],
            'amount_poisha' => \App\Support\Money::toPoisha($data['amount']),
            'status' => 'pending',
            'reason' => $data['reason'] ?? null,
            'issued_by' => auth()->id(),
        ]);

        Audit::record('library_fine.create', $fine, null, $fine->only(['fine_type', 'amount_poisha']), $fine->id);

        return redirect()->route('admin.library-fines.index')->with('status', 'Fine recorded.');
    }

    public function update(LibraryFineRequest $request, LibraryFine $fine): RedirectResponse
    {
        abort_unless($fine->status === 'pending', 422, 'This fine is already resolved.');

        $data = $request->validated();

        $fine->update([
            'status' => $data['status'],
            'resolved_at' => now(),
            'resolution_note' => $data['resolution_note'] ?? null,
        ]);

        Audit::record('library_fine.update', $fine, null, $fine->only(['status', 'resolution_note']), $fine->id);

        return redirect()->route('admin.library-fines.index')->with('status', 'Fine updated.');
    }
}
