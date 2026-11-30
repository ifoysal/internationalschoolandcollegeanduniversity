<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\JournalEntry;
use App\Services\CampusScopeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $campusIds = $this->scope->applyTo(Campus::query(), $user, $user->institution_id)->pluck('id');

        $entries = JournalEntry::where('institution_id', $user->institution_id)
            ->where('status', 'posted')
            ->when($request->source_type, fn ($q, $v) => $q->where('source_type', $v))
            ->when($request->from, fn ($q, $v) => $q->where('posted_on', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->where('posted_on', '<=', $v))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('entry_no', 'like', "%{$v}%")->orWhere('memo', 'like', "%{$v}%")))
            ->when($campusIds->isNotEmpty(), function ($q) use ($campusIds) {
                // Scoped users only see entries touching their campuses.
                $q->whereHas('lines', fn ($l) => $l->whereIn('campus_id', $campusIds));
            })
            ->with('postedBy:id,name_en')
            ->orderByDesc('posted_on')->orderByDesc('entry_no')
            ->paginate(25)->withQueryString();

        $sourceTypes = JournalEntry::where('institution_id', $user->institution_id)
            ->whereNotNull('source_type')->distinct()->orderBy('source_type')->pluck('source_type');

        return view('admin.journals.index', [
            'entries' => $entries,
            'sourceTypes' => $sourceTypes,
        ]);
    }

    public function show(JournalEntry $journalEntry): View
    {
        abort_unless($journalEntry->institution_id === request()->user()->institution_id, 403);
        $journalEntry->load(['lines.account', 'lines.campus:id,name_en', 'postedBy:id,name_en', 'financialYear']);

        return view('admin.journals.show', ['entry' => $journalEntry]);
    }
}
