<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SubjectRequest;
use App\Models\Subject;
use App\Models\SubjectCategory;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(): View
    {
        $subjects = Subject::with('category')
            ->orderBy('code')
            ->paginate(25);

        return view('admin.subjects.index', compact('subjects'));
    }

    public function create(): View
    {
        return view('admin.subjects.form', [
            'subject' => null,
            'categories' => SubjectCategory::orderBy('name_en')->get(),
        ]);
    }

    public function store(SubjectRequest $request): RedirectResponse
    {
        $subject = Subject::create($request->validated() + ['is_credit_based' => $request->boolean('is_credit_based')]);

        Audit::record('subject.create', $subject, null, $subject->only(['code', 'name_en', 'subject_category_id', 'is_credit_based']), null);

        return redirect()->route('admin.subjects.index')->with('status', 'Subject created.');
    }

    public function edit(Subject $subject): View
    {
        return view('admin.subjects.form', [
            'subject' => $subject,
            'categories' => SubjectCategory::orderBy('name_en')->get(),
        ]);
    }

    public function update(SubjectRequest $request, Subject $subject): RedirectResponse
    {
        $subject->update($request->validated() + ['is_credit_based' => $request->boolean('is_credit_based')]);

        Audit::record('subject.update', $subject, null, $subject->only(['code', 'name_en', 'subject_category_id', 'is_credit_based', 'status']), null);

        return redirect()->route('admin.subjects.index')->with('status', 'Subject updated.');
    }
}
