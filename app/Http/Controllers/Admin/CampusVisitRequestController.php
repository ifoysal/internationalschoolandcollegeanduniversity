<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CampusVisitRequest;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CampusVisitRequestController extends Controller
{
    public function index(Request $request): View
    {
        $visits = CampusVisitRequest::with(['campus', 'handler'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('campus'), fn ($q, $c) => $q->where('campus_id', $c))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.visit-requests.index', [
            'visits' => $visits,
            'statuses' => CampusVisitRequest::STATUSES,
            'campuses' => \App\Models\Campus::orderBy('name_en')->get(['id', 'name_en']),
            'currentStatus' => $request->query('status'),
            'currentCampus' => $request->query('campus'),
        ]);
    }

    public function update(Request $request, CampusVisitRequest $visitRequest): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(CampusVisitRequest::STATUSES)],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $old = $visitRequest->only(['status', 'admin_notes']);
        $visitRequest->update($data);

        Audit::record('campus_visit.update', $visitRequest, $old, $data, $visitRequest->campus_id);

        return redirect()->route('admin.visit-requests.index')->with('status', 'Visit request updated.');
    }
}
