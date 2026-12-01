<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdmissionInquiry;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdmissionInquiryController extends Controller
{
    public function index(Request $request): View
    {
        $inquiries = AdmissionInquiry::with(['program', 'campus', 'assignee'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.inquiries.index', [
            'inquiries' => $inquiries,
            'statuses' => AdmissionInquiry::STATUSES,
            'currentStatus' => $request->query('status'),
        ]);
    }

    public function show(AdmissionInquiry $inquiry): View
    {
        $inquiry->load(['program', 'campus', 'educationLevel', 'assignee']);

        return view('admin.inquiries.show', [
            'inquiry' => $inquiry,
            'statuses' => AdmissionInquiry::STATUSES,
            'application' => $inquiry->application()->with(['session.campus', 'circular.program'])->first(),
            'openCirculars' => \App\Models\AdmissionCircular::where('status', 'open')
                ->with(['session.campus', 'program'])
                ->when($inquiry->campus_id, fn ($q) => $q->whereHas('session', fn ($s) => $s->where('campus_id', $inquiry->campus_id)))
                ->orderBy('created_at', 'desc')
                ->get(),
            'agents' => User::with('profile:id,user_id,full_name_en')
                ->whereHas('roles', fn ($q) => $q->where('key', 'like', '%admission%'))
                ->orWhereHas('roles.permissions', fn ($q) => $q->where('key', 'website.inquiries.update'))
                ->orderBy('email')->limit(100)->get(['id', 'email', 'phone']),
        ]);
    }

    public function convert(Request $request, AdmissionInquiry $inquiry): RedirectResponse
    {
        abort_if($inquiry->admission_application_id !== null, 422, 'Inquiry already converted.');

        $data = $request->validate([
            'circular_id' => ['required', Rule::exists('admission_circulars', 'id')],
        ]);

        $circular = \App\Models\AdmissionCircular::with('session.campus')->findOrFail($data['circular_id']);
        abort_unless($circular->status === 'open', 422, 'Circular is not open for applications.');

        $session = $circular->session;

        $application = \App\Models\AdmissionApplication::create([
            'reference' => (string) \Illuminate\Support\Str::ulid(),
            'session_id' => $session->id,
            'circular_id' => $circular->id,
            'applicant_name' => $inquiry->name,
            'guardian_name' => $inquiry->guardian_name,
            'guardian_phone' => $inquiry->phone,
            'status' => 'submitted',
        ]);

        $old = $inquiry->only(['status', 'admin_notes']);
        $inquiry->update([
            'status' => AdmissionInquiry::STATUS_CONVERTED,
            'admission_application_id' => $application->id,
            'last_contacted_at' => now(),
            'admin_notes' => trim(($inquiry->admin_notes ? $inquiry->admin_notes."\n" : '')
                .'Converted to application '.$application->reference.' on '.now()->format('d M Y H:i').'.'),
        ]);

        Audit::record('admission_inquiry.convert', $inquiry, $old,
            $inquiry->only(['status', 'admission_application_id']), $inquiry->campus_id ?? $session->campus_id);
        Audit::record('admission_application.create', $application, null,
            $application->only(['reference', 'session_id', 'circular_id', 'applicant_name', 'status']),
            $session->campus_id, 'Converted from inquiry '.$inquiry->id);

        return redirect()->route('admin.inquiries.show', $inquiry)
            ->with('status', 'Converted to application '.$application->reference.'.');
    }

    public function update(Request $request, AdmissionInquiry $inquiry): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(AdmissionInquiry::STATUSES)],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $old = $inquiry->only(['status', 'admin_notes']);
        $inquiry->update($data + ['last_contacted_at' => now()]);

        Audit::record('admission_inquiry.update', $inquiry, $old, $inquiry->only(['status', 'admin_notes']), $inquiry->campus_id);

        return redirect()->route('admin.inquiries.show', $inquiry)->with('status', 'Inquiry updated.');
    }

    public function assign(Request $request, AdmissionInquiry $inquiry): RedirectResponse
    {
        $data = $request->validate([
            'assigned_to' => ['nullable', Rule::exists('users', 'id')],
        ]);

        $inquiry->update($data);

        Audit::record('admission_inquiry.assign', $inquiry, null, $data, $inquiry->campus_id);

        return redirect()->route('admin.inquiries.show', $inquiry)->with('status', 'Assignment updated.');
    }
}
