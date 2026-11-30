<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Program;
use Illuminate\View\View;

class ProgramController extends Controller
{
    public function index(): View
    {
        $programs = Program::where('status', 'active')
            ->with(['campus', 'educationLevel', 'department'])
            ->orderBy('name_en')
            ->paginate(24);

        return view('public.programs.index', compact('programs'));
    }

    public function show(Program $program): View
    {
        abort_unless($program->status === 'active', 404);

        $program->load(['campus', 'educationLevel', 'department', 'curriculumVersion.curriculum']);

        return view('public.programs.show', ['program' => $program]);
    }
}
