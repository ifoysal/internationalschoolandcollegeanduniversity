<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Institution;
use App\Models\PurchaseRequest;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PurchaseRequestController extends Controller
{
    public function index(): View
    {
        $requests = PurchaseRequest::with(['campus', 'requester'])
            ->when(request('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.purchase-requests.index', [
            'requests' => $requests,
            'campuses' => Campus::where('status', 'active')->orderBy('name_en')->get(['id', 'name_en']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'campus_id' => ['nullable', 'exists:campuses,id'],
            'purpose' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:191'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
        ]);

        $pr = \Illuminate\Support\Facades\DB::transaction(function () use ($data, $request) {
            return PurchaseRequest::create([
                'institution_id' => Institution::currentId(),
                'campus_id' => $data['campus_id'] ?? null,
                'pr_no' => $this->nextPrNo(),
                'purpose' => $data['purpose'] ?? null,
                'items' => $data['items'],
                'status' => 'submitted',
                'requested_by' => $request->user()->id,
            ]);
        });

        Audit::record('purchase_request.create', $pr, null, $pr->only(['pr_no', 'status']), $pr->campus_id);

        return redirect()->route('admin.purchase-requests.index')->with('status', 'Purchase request submitted.');
    }

    public function decide(Request $request, PurchaseRequest $pr): RedirectResponse
    {
        abort_unless($pr->status === 'submitted', 422, 'Request already decided.');

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
        ]);

        $pr->update([
            'status' => $data['decision'],
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);

        Audit::record('purchase_request.'.$data['decision'], $pr, null, ['status' => $data['decision']], $pr->campus_id);

        return back()->with('status', 'Request '.$data['decision'].'.');
    }

    private function nextPrNo(): string
    {
        $prefix = 'PR-'.now()->format('Y').'-';
        $last = PurchaseRequest::where('pr_no', 'like', $prefix.'%')
            ->orderByDesc('pr_no')->lockForUpdate()->value('pr_no');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
