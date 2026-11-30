<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LibraryMembershipRequest;
use App\Models\Institution;
use App\Models\LibraryBranch;
use App\Models\LibraryMembership;
use App\Models\Student;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LibraryMembershipController extends Controller
{
    public function index(): View
    {
        $memberships = LibraryMembership::with(['branch', 'student.user.profile', 'user.profile'])
            ->when(request('q'), fn ($q, $term) => $q->where('membership_no', 'like', "%{$term}%"))
            ->when(request('status'), fn ($q, $status) => $q->where('status', $status))
            ->when(request('branch'), fn ($q, $branch) => $q->where('library_branch_id', $branch))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.library-members.index', [
            'memberships' => $memberships,
            'branches' => LibraryBranch::orderBy('name_en')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.library-members.form', $this->formData(null));
    }

    public function store(LibraryMembershipRequest $request): RedirectResponse
    {
        $membership = LibraryMembership::create($request->validated() + [
            'institution_id' => Institution::value('id'),
        ]);

        Audit::record('library_membership.create', $membership, null, $membership->only(['membership_no', 'member_type', 'status']), $membership->id);

        return redirect()->route('admin.library-members.index')->with('status', 'Membership created.');
    }

    public function edit(LibraryMembership $membership): View
    {
        return view('admin.library-members.form', $this->formData($membership));
    }

    public function update(LibraryMembershipRequest $request, LibraryMembership $membership): RedirectResponse
    {
        $old = $membership->only(['membership_no', 'member_type', 'status', 'expires_on']);
        $membership->update($request->validated());

        Audit::record('library_membership.update', $membership, $old, $membership->only(array_keys($old)), $membership->id);

        return redirect()->route('admin.library-members.index')->with('status', 'Membership updated.');
    }

    private function formData(?LibraryMembership $membership): array
    {
        return [
            'membership' => $membership,
            'branches' => LibraryBranch::where('status', 'active')->orderBy('name_en')->get(),
            'students' => Student::with('user.profile')->orderBy('student_no')->limit(500)->get(),
            'users' => User::with('profile')->orderBy('email')->limit(500)->get(),
        ];
    }
}
