<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AcademicYearRequest;
use App\Models\AcademicYear;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    public function index(): View
    {
        $years = AcademicYear::where('institution_id', request()->user()->institution_id)
            ->withCount('terms')
            ->orderByDesc('starts_on')
            ->paginate(15);

        return view('admin.academic-years.index', compact('years'));
    }

    public function create(): View
    {
        return view('admin.academic-years.form', ['year' => null]);
    }

    public function store(AcademicYearRequest $request): RedirectResponse
    {
        $year = DB::transaction(function () use ($request) {
            $year = AcademicYear::create($request->safe()->except('terms') + [
                'institution_id' => $request->user()->institution_id,
            ]);
            $this->syncTerms($year, $request->validated('terms', []));

            return $year;
        });

        Audit::record('academic_year.create', $year, null, $year->only(['name', 'starts_on', 'ends_on', 'status']));

        return redirect()->route('admin.academic-years.index')
            ->with('status', 'Academic year created.');
    }

    public function edit(AcademicYear $academicYear): View
    {
        abort_unless($academicYear->institution_id === request()->user()->institution_id, 404);
        $academicYear->load('terms');

        return view('admin.academic-years.form', ['year' => $academicYear]);
    }

    public function update(AcademicYearRequest $request, AcademicYear $academicYear): RedirectResponse
    {
        abort_unless($academicYear->institution_id === request()->user()->institution_id, 404);

        DB::transaction(function () use ($request, $academicYear) {
            $academicYear->update($request->safe()->except('terms'));
            $this->syncTerms($academicYear, $request->validated('terms', []));
        });

        Audit::record('academic_year.update', $academicYear, null, $academicYear->only(['name', 'starts_on', 'ends_on', 'status']));

        return redirect()->route('admin.academic-years.index')
            ->with('status', 'Academic year updated.');
    }

    private function syncTerms(AcademicYear $year, array $terms): void
    {
        $keep = [];
        foreach (array_values($terms) as $i => $term) {
            $attrs = [
                'name' => $term['name'],
                'kind' => $term['kind'] ?? 'term',
                'starts_on' => $term['starts_on'] ?? null,
                'ends_on' => $term['ends_on'] ?? null,
                'sequence' => $term['sequence'] ?? ($i + 1),
            ];
            if (! empty($term['id'])) {
                $existing = $year->terms()->whereKey($term['id'])->first();
                if ($existing) {
                    $existing->update($attrs);
                    $keep[] = $existing->id;
                    continue;
                }
            }
            $keep[] = $year->terms()->create($attrs)->id;
        }
        $year->terms()->whereNotIn('id', $keep)->delete();
    }
}
