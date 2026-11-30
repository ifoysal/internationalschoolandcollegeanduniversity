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
            'agents' => User::whereHas('roles', fn ($q) => $q->where('key', 'like', '%admission%'))
                ->orWhereHas('roles.permissions', fn ($q) => $q->where('key', 'website.inquiries.update'))
                ->orderBy('name')->limit(100)->get(['id', 'name', 'email']),
        ]);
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
