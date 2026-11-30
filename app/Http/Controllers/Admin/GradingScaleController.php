<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GradingScaleRequest;
use App\Http\Requests\Admin\GradingScaleVersionRequest;
use App\Models\CurriculumVersion;
use App\Models\GradingScale;
use App\Models\GradingScaleVersion;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GradingScaleController extends Controller
{
    public function index(): View
    {
        $scales = GradingScale::with(['curriculumVersion.curriculum', 'versions' => fn ($q) => $q->withCount('rules')])
            ->orderBy('name')
            ->get();

        return view('admin.grading-scales.index', compact('scales'));
    }

    public function create(): View
    {
        return view('admin.grading-scales.form', [
            'scale' => null,
            'versions' => CurriculumVersion::with('curriculum')->orderBy('version')->get(['id', 'curriculum_id', 'version']),
        ]);
    }

    public function store(GradingScaleRequest $request): RedirectResponse
    {
        $scale = GradingScale::create($request->validated());

        Audit::record('grading_scale.create', $scale, null, $scale->only(['name', 'curriculum_version_id']), null);

        return redirect()->route('admin.grading-scales.index')->with('status', 'Grading scale created.');
    }

    public function edit(GradingScale $scale): View
    {
        return view('admin.grading-scales.form', [
            'scale' => $scale,
            'versions' => CurriculumVersion::with('curriculum')->orderBy('version')->get(['id', 'curriculum_id', 'version']),
        ]);
    }

    public function update(GradingScaleRequest $request, GradingScale $scale): RedirectResponse
    {
        $scale->update($request->validated());

        Audit::record('grading_scale.update', $scale, null, $scale->only(['name', 'curriculum_version_id']), null);

        return redirect()->route('admin.grading-scales.index')->with('status', 'Grading scale updated.');
    }

    public function show(GradingScale $scale): View
    {
        $scale->load(['versions' => fn ($q) => $q->orderBy('version')->withCount('rules')]);

        return view('admin.grading-scales.show', compact('scale'));
    }

    public function storeVersion(GradingScaleVersionRequest $request, GradingScale $scale): RedirectResponse
    {
        $version = DB::transaction(function () use ($request, $scale) {
            $version = GradingScaleVersion::create($request->safe()->except('rules') + [
                'grading_scale_id' => $scale->id,
            ]);
            $this->syncRules($version, $request->validated('rules', []));

            return $version;
        });

        Audit::record('grading_scale_version.create', $version, null, $version->only(['grading_scale_id', 'version']), null);

        return redirect()->route('admin.grading-scales.show', $scale)->with('status', 'Version created.');
    }

    public function editVersion(GradingScale $scale, GradingScaleVersion $version): View
    {
        abort_unless($version->grading_scale_id === $scale->id, 404);
        $version->load('rules');

        return view('admin.grading-scales.version-form', compact('scale', 'version'));
    }

    public function updateVersion(GradingScaleVersionRequest $request, GradingScale $scale, GradingScaleVersion $version): RedirectResponse
    {
        abort_unless($version->grading_scale_id === $scale->id, 404);

        DB::transaction(function () use ($request, $version) {
            $version->update($request->safe()->except('rules'));
            $this->syncRules($version, $request->validated('rules', []));
        });

        Audit::record('grading_scale_version.update', $version, null, $version->only(['version', 'effective_from', 'effective_to']), null);

        return redirect()->route('admin.grading-scales.show', $scale)->with('status', 'Version updated.');
    }

    private function syncRules(GradingScaleVersion $version, array $rules): void
    {
        $keep = [];
        foreach (array_values($rules) as $rule) {
            $attrs = [
                'min_percent' => $rule['min_percent'],
                'max_percent' => $rule['max_percent'],
                'letter' => $rule['letter'],
                'grade_point' => $rule['grade_point'] ?? null,
                'remark' => $rule['remark'] ?? null,
            ];
            if (! empty($rule['id'])) {
                $existing = $version->rules()->whereKey($rule['id'])->first();
                if ($existing) {
                    $existing->update($attrs);
                    $keep[] = $existing->id;
                    continue;
                }
            }
            $keep[] = $version->rules()->create($attrs)->id;
        }
        $version->rules()->whereNotIn('id', $keep)->delete();
    }
}
