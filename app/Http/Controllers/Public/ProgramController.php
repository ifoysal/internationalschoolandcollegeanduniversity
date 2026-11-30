<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Models\Program;
use Illuminate\View\View;

class ProgramController extends Controller
{
    public function index(\Illuminate\Http\Request $request): View
    {
        $programs = Program::where('status', 'active')
            ->with(['campus', 'educationLevel', 'department'])
            ->when($request->filled('level'), fn ($q) => $q->where('education_level_id', $request->input('level')))
            ->when($request->filled('campus'), fn ($q) => $q->where('campus_id', $request->input('campus')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q')->trim().'%';
                $q->where(fn ($w) => $w->where('name_en', 'like', $term)
                    ->orWhere('name_bn', 'like', $term)
                    ->orWhere('code', 'like', $term));
            })
            ->orderBy('name_en')
            ->paginate(24)
            ->withQueryString();

        return view('public.programs.index', [
            'programs' => $programs,
            'institution' => Institution::first(),
            'levels' => \App\Models\EducationLevel::orderBy('code')->get(),
            'campuses' => \App\Models\Campus::where('status', 'active')->orderBy('name_en')->get(),
            'filters' => $request->only(['level', 'campus', 'q']),
        ]);
    }

    public function show(Program $program): View
    {
        abort_unless($program->status === 'active', 404);

        $program->load(['campus', 'educationLevel', 'department', 'curriculumVersion.curriculum']);

        return view('public.programs.show', [
            'program' => $program,
            'institution' => $program->campus?->institution ?? Institution::first(),
        ]);
    }
}
