<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CmsFaqRequest;
use App\Models\CmsFaq;
use App\Models\Institution;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CmsFaqController extends Controller
{
    public function index(): View
    {
        $faqs = CmsFaq::orderBy('scope_type')->orderBy('sort_order')->orderBy('question_en')->paginate(30);

        return view('admin.faqs.index', compact('faqs'));
    }

    public function create(): View
    {
        return view('admin.faqs.form', ['faq' => null]);
    }

    public function store(CmsFaqRequest $request): RedirectResponse
    {
        $faq = CmsFaq::create($request->validated() + [
            'institution_id' => Institution::value('id'),
            'is_visible' => $request->boolean('is_visible'),
        ]);

        Audit::record('cms_faq.create', $faq, null, $faq->only(['question_en', 'status']), null);

        return redirect()->route('admin.faqs.index')->with('status', 'FAQ created.');
    }

    public function edit(CmsFaq $faq): View
    {
        return view('admin.faqs.form', ['faq' => $faq]);
    }

    public function update(CmsFaqRequest $request, CmsFaq $faq): RedirectResponse
    {
        $faq->update($request->validated() + ['is_visible' => $request->boolean('is_visible')]);

        Audit::record('cms_faq.update', $faq, null, $faq->only(['question_en', 'status']), null);

        return redirect()->route('admin.faqs.index')->with('status', 'FAQ updated.');
    }

    public function destroy(CmsFaq $faq): RedirectResponse
    {
        $faq->delete();
        Audit::record('cms_faq.delete', $faq, null, null, null);

        return redirect()->route('admin.faqs.index')->with('status', 'FAQ deleted.');
    }
}
