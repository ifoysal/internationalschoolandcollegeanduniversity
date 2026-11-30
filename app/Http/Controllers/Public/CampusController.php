<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use Illuminate\View\View;

class CampusController extends Controller
{
    public function index(): View
    {
        $campuses = Campus::where('status', 'active')
            ->withCount(['programs', 'faculties', 'departments'])
            ->with(['institution', 'coverImage'])
            ->get();

        return view('public.campuses.index', [
            'campuses' => $campuses,
            'institution' => $campuses->first()?->institution ?? \App\Models\Institution::first(),
        ]);
    }

    public function show(Campus $campus): View
    {
        abort_unless($campus->status === 'active', 404);

        $campus->load(['institution', 'coverImage', 'buildings.rooms', 'programs.educationLevel', 'faculties', 'departments']);

        return view('public.campuses.show', [
            'campus' => $campus,
            'institution' => $campus->institution ?? \App\Models\Institution::first(),
            'levels' => $campus->programs->pluck('educationLevel')->filter()->unique('id')->sortBy('code')->values(),
        ]);
    }
}
