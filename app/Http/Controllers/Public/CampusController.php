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
            ->with('institution')
            ->get();

        return view('public.campuses.index', compact('campuses'));
    }
}
