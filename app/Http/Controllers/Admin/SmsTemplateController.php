<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SmsTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SmsTemplateController extends Controller
{
    public function index(): View
    {
        $templates = SmsTemplate::where('institution_id', Auth::user()->institution_id)
            ->latest()->paginate(30);

        return view('admin.sms.templates', compact('templates'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        SmsTemplate::create($data + [
            'institution_id' => Auth::user()->institution_id,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('admin.sms.templates.index')->with('status', __('portal.sms.template_saved'));
    }

    public function update(Request $request, SmsTemplate $template): RedirectResponse
    {
        $this->authorizeTemplate($template);
        $template->update($this->validateData($request));

        return redirect()->route('admin.sms.templates.index')->with('status', __('portal.sms.template_saved'));
    }

    public function destroy(SmsTemplate $template): RedirectResponse
    {
        $this->authorizeTemplate($template);
        $template->delete();

        return redirect()->route('admin.sms.templates.index')->with('status', __('portal.sms.template_deleted'));
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:1000'],
            'purpose' => ['nullable', 'in:transactional,promotional'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }

    private function authorizeTemplate(SmsTemplate $template): void
    {
        abort_unless($template->institution_id === Auth::user()->institution_id, 404);
    }
}
