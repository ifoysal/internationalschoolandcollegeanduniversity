<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CurriculumSubjectRequest;
use App\Models\Curriculum;
use App\Models\CurriculumSubject;
use App\Models\CurriculumVersion;
use App\Models\EducationLevel;
use App\Models\Subject;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CurriculumController extends Controller
{
    public function index(): View
    {
        $curricula = Curriculum::with(['versions' => fn ($q) => $q->withCount('subjects')->orderBy('version')])
            ->orderBy('code')
            ->get();

        return view('admin.curricula.index', compact('curricula'));
    }

    public function show(CurriculumVersion $version): View
    {
        $version->load(['curriculum', 'subjects.subject', 'subjects.educationLevel']);

        return view('admin.curricula.show', [
            'version' => $version,
            'subjects' => Subject::where('status', 'active')->orderBy('code')->get(['id', 'code', 'name_en']),
            'levels' => EducationLevel::orderBy('code')->get(['id', 'code', 'name_en']),
            'mappedIds' => $version->subjects->pluck('subject_id')->all(),
        ]);
    }

    public function storeSubject(CurriculumSubjectRequest $request, CurriculumVersion $version): RedirectResponse
    {
        $mapping = CurriculumSubject::create($request->validated() + [
            'curriculum_version_id' => $version->id,
            'is_compulsory' => $request->boolean('is_compulsory'),
        ]);

        Audit::record('curriculum_subject.add', $mapping, null, $mapping->only(['curriculum_version_id', 'subject_id', 'education_level_id']), null);

        return redirect()->route('admin.curricula.show', $version)->with('status', 'Subject added to curriculum.');
    }

    public function destroySubject(CurriculumVersion $version, CurriculumSubject $mapping): RedirectResponse
    {
        abort_unless($mapping->curriculum_version_id === $version->id, 404);

        Audit::record('curriculum_subject.remove', $mapping, $mapping->only(['subject_id', 'education_level_id']), null, null);
        $mapping->delete();

        return redirect()->route('admin.curricula.show', $version)->with('status', 'Subject removed from curriculum.');
    }
}
