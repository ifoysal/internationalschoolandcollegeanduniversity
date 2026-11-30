<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssessmentSchemeRequest;
use App\Models\AssessmentScheme;
use App\Models\CurriculumVersion;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssessmentSchemeController extends Controller
{
    public function index(): View
    {
        $schemes = AssessmentScheme::with(['curriculumVersion.curriculum', 'components'])
            ->orderBy('name')
            ->paginate(25);

        return view('admin.assessment-schemes.index', compact('schemes'));
    }

    public function create(): View
    {
        return view('admin.assessment-schemes.form', [
            'scheme' => null,
            'versions' => CurriculumVersion::with('curriculum')->orderBy('version')->get(['id', 'curriculum_id', 'version']),
        ]);
    }

    public function store(AssessmentSchemeRequest $request): RedirectResponse
    {
        $scheme = DB::transaction(function () use ($request) {
            $scheme = AssessmentScheme::create($request->safe()->except('components'));
            $this->syncComponents($scheme, $request->validated('components', []));

            return $scheme;
        });

        Audit::record('assessment_scheme.create', $scheme, null, $scheme->only(['curriculum_version_id', 'name']), null);

        return redirect()->route('admin.assessment-schemes.index')->with('status', 'Assessment scheme created.');
    }

    public function edit(AssessmentScheme $scheme): View
    {
        $scheme->load('components');

        return view('admin.assessment-schemes.form', [
            'scheme' => $scheme,
            'versions' => CurriculumVersion::with('curriculum')->orderBy('version')->get(['id', 'curriculum_id', 'version']),
        ]);
    }

    public function update(AssessmentSchemeRequest $request, AssessmentScheme $scheme): RedirectResponse
    {
        DB::transaction(function () use ($request, $scheme) {
            $scheme->update($request->safe()->except('components'));
            $this->syncComponents($scheme, $request->validated('components', []));
        });

        Audit::record('assessment_scheme.update', $scheme, null, $scheme->only(['curriculum_version_id', 'name']), null);

        return redirect()->route('admin.assessment-schemes.index')->with('status', 'Assessment scheme updated.');
    }

    private function syncComponents(AssessmentScheme $scheme, array $components): void
    {
        $keep = [];
        foreach (array_values($components) as $component) {
            $attrs = [
                'name' => $component['name'],
                'type' => $component['type'],
                'max_marks' => $component['max_marks'],
                'pass_marks' => $component['pass_marks'] ?? null,
                'weight' => $component['weight'] ?? null,
            ];
            if (! empty($component['id'])) {
                $existing = $scheme->components()->whereKey($component['id'])->first();
                if ($existing) {
                    $existing->update($attrs);
                    $keep[] = $existing->id;
                    continue;
                }
            }
            $keep[] = $scheme->components()->create($attrs)->id;
        }
        $scheme->components()->whereNotIn('id', $keep)->delete();
    }
}
