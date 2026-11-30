<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelAttendance;
use App\Models\HostelComplaint;
use App\Models\HostelVisitor;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HostelOpsController extends Controller
{
    // ---------- Visitors ----------

    public function visitors(): View
    {
        return view('admin.hostel-ops.visitors', [
            'visitors' => HostelVisitor::with(['hostel:id,name_en', 'allocation.student.user.profile', 'loggedBy.profile'])
                ->when(request('hostel'), fn ($q, $v) => $q->where('hostel_id', $v))
                ->latest()->paginate(30)->withQueryString(),
            'hostels' => Hostel::orderBy('code')->get(['id', 'code', 'name_en']),
            'activeAllocations' => HostelAllocation::where('status', 'active')
                ->with('student.user.profile', 'bed.room.building.hostel')
                ->limit(500)->get(),
        ]);
    }

    public function storeVisitor(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hostel_id' => ['required', 'string', 'exists:hostels,id'],
            'hostel_allocation_id' => ['nullable', 'string', 'exists:hostel_allocations,id'],
            'visitor_name' => ['required', 'string', 'max:120'],
            'visitor_phone' => ['nullable', 'string', 'max:30'],
            'relation' => ['nullable', 'string', 'max:60'],
        ]);

        $visitor = HostelVisitor::create($data + ['in_at' => now(), 'logged_by' => $request->user()->id]);
        Audit::record('hostel_visitor.create', $visitor, null, null, null);

        return redirect()->route('admin.hostel-ops.visitors')->with('status', 'Visitor logged in.');
    }

    public function checkoutVisitor(HostelVisitor $visitor): RedirectResponse
    {
        abort_if($visitor->out_at !== null, 422, 'Visitor already checked out.');
        $visitor->update(['out_at' => now()]);
        Audit::record('hostel_visitor.checkout', $visitor, null, null, null);

        return redirect()->route('admin.hostel-ops.visitors')->with('status', 'Visitor checked out.');
    }

    // ---------- Attendance ----------

    public function attendance(): View
    {
        $date = request('date', now()->toDateString());

        return view('admin.hostel-ops.attendance', [
            'date' => $date,
            'hostels' => Hostel::orderBy('code')->get(['id', 'code', 'name_en']),
            'records' => HostelAttendance::whereDate('att_date', $date)
                ->with('allocation.student.user.profile', 'allocation.bed.room.building.hostel')
                ->get()
                ->keyBy('hostel_allocation_id'),
            'allocations' => HostelAllocation::where('status', 'active')
                ->when(request('hostel'), fn ($q, $v) => $q->whereHas('bed.room.building', fn ($b) => $b->where('hostel_id', $v)))
                ->with('student.user.profile', 'bed.room.building.hostel')
                ->limit(500)->get(),
        ]);
    }

    public function storeAttendance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'att_date' => ['required', 'date'],
            'records' => ['required', 'array'],
            'records.*' => ['required', Rule::in(['present', 'absent', 'leave', 'outing'])],
        ]);

        foreach ($data['records'] as $allocationId => $status) {
            abort_unless(HostelAllocation::whereKey($allocationId)->where('status', 'active')->exists(), 422, 'Invalid allocation.');
            $record = HostelAttendance::where('hostel_allocation_id', $allocationId)
                ->whereDate('att_date', $data['att_date'])->first()
                ?? new HostelAttendance(['hostel_allocation_id' => $allocationId, 'att_date' => $data['att_date']]);
            $record->status = $status;
            $record->save();
        }

        Audit::record('hostel_attendance.mark', null, null, ['date' => $data['att_date'], 'count' => count($data['records'])], null);

        return redirect()->route('admin.hostel-ops.attendance', ['date' => $data['att_date']])->with('status', 'Attendance saved.');
    }

    // ---------- Complaints ----------

    public function complaints(): View
    {
        return view('admin.hostel-ops.complaints', [
            'complaints' => HostelComplaint::with(['hostel:id,name_en', 'student.user.profile', 'raiser.profile', 'resolver.profile'])
                ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
                ->when(request('hostel'), fn ($q, $v) => $q->where('hostel_id', $v))
                ->latest()->paginate(25)->withQueryString(),
            'hostels' => Hostel::orderBy('code')->get(['id', 'code', 'name_en']),
            'students' => \App\Models\Student::with('user.profile')->orderBy('student_no')->limit(500)->get(),
        ]);
    }

    public function storeComplaint(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hostel_id' => ['required', 'string', 'exists:hostels,id'],
            'student_id' => ['nullable', 'string', 'exists:students,id'],
            'subject' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'priority' => ['nullable', Rule::in(['low', 'normal', 'high', 'urgent'])],
        ]);

        $complaint = HostelComplaint::create($data + [
            'status' => 'open',
            'raised_by' => $request->user()->id,
        ]);
        Audit::record('hostel_complaint.create', $complaint, null, null, null);

        return redirect()->route('admin.hostel-ops.complaints')->with('status', 'Complaint logged.');
    }

    public function decideComplaint(Request $request, HostelComplaint $complaint): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['in_progress', 'resolved', 'closed'])],
            'resolution' => ['nullable', 'string', 'max:2000'],
        ]);

        $resolved = in_array($data['decision'], ['resolved', 'closed']);
        $complaint->update([
            'status' => $data['decision'],
            'resolution' => $data['resolution'] ?? $complaint->resolution,
            'resolved_by' => $resolved ? $request->user()->id : $complaint->resolved_by,
            'resolved_at' => $resolved ? now() : $complaint->resolved_at,
        ]);

        Audit::record('hostel_complaint.'.$data['decision'], $complaint, null, null, null);

        return redirect()->route('admin.hostel-ops.complaints')->with('status', 'Complaint updated.');
    }
}
