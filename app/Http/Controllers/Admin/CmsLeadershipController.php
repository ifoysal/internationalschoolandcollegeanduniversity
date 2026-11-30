<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CmsLeadershipRequest;
use App\Models\CmsLeadershipMessage;
use App\Models\CmsMedia;
use App\Models\Institution;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CmsLeadershipController extends Controller
{
    public function index(): View
    {
        $items = CmsLeadershipMessage::with('photo')->latest()->paginate(30);

        return view('admin.leadership.index', compact('items'));
    }

    public function create(): View
    {
        return view('admin.leadership.form', [
            'item' => null,
            'media' => CmsMedia::where('kind', 'image')->latest()->limit(50)->get(),
        ]);
    }

    public function store(CmsLeadershipRequest $request): RedirectResponse
    {
        $item = CmsLeadershipMessage::create($request->validated() + [
            'institution_id' => Institution::value('id'),
            'created_by' => Auth::id(),
        ]);

        Audit::record('cms_leadership.create', $item, null, $item->only(['person_name', 'status']), null);

        return redirect()->route('admin.leadership.index')->with('status', 'Leadership message created.');
    }

    public function edit(CmsLeadershipMessage $leadership): View
    {
        return view('admin.leadership.form', [
            'item' => $leadership,
            'media' => CmsMedia::where('kind', 'image')->latest()->limit(50)->get(),
        ]);
    }

    public function update(CmsLeadershipRequest $request, CmsLeadershipMessage $leadership): RedirectResponse
    {
        $leadership->update($request->validated());

        Audit::record('cms_leadership.update', $leadership, null, $leadership->only(['person_name', 'status']), null);

        return redirect()->route('admin.leadership.index')->with('status', 'Leadership message updated.');
    }

    public function destroy(CmsLeadershipMessage $leadership): RedirectResponse
    {
        $leadership->delete();
        Audit::record('cms_leadership.delete', $leadership, null, null, null);

        return redirect()->route('admin.leadership.index')->with('status', 'Leadership message deleted.');
    }
}
