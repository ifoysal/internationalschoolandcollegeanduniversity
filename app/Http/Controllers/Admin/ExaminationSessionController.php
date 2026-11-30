<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExaminationSessionRequest;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\ExaminationSession;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ExaminationSessionController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $user = request()->user();
        $campusIds = $this->scopedCampuses($user)->pluck('id');

        $sessions = ExaminationSession::whereIn('campus_id', $campusIds)
            ->with(['campus', 'academicYear', 'term', 'exams'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.exam-sessions.index', compact('sessions'));
    }

    public function create(): View
    {
        return view('admin.exam-sessions.form', [
            'session' => null,
            'campuses' => $this->campusOptions(),
            'academicYears' => $this->academicYearOptions(),
            'terms' => AcademicTerm::whereIn('academic_year_id',
                AcademicYear::where('institution_id', request()->user()->institution_id)->select('id')
            )->orderBy('starts_on')->get(['id', 'academic_year_id', 'name', 'kind']),
        ]);
    }

    public function store(ExaminationSessionRequest $request): RedirectResponse
    {
        $this->assertCampusAllowed($request->input('campus_id'));

        $session = ExaminationSession::create($request->validated());

        Audit::record('exam_session.create', $session, null, $session->only(['campus_id', 'academic_year_id', 'term_id', 'name', 'status']), $session->campus_id);

        return redirect()->route('admin.exam-sessions.show', $session)->with('status', 'Examination session created.');
    }

    public function show(ExaminationSession $examinationSession): View
    {
        $this->assertCampusAllowed($examinationSession->campus_id);

        $examinationSession->load(['campus', 'academicYear', 'term', 'exams.examType', 'exams.class', 'exams.subjects.subject', 'exams.candidates']);

        return view('admin.exam-sessions.show', compact('examinationSession'));
    }

    public function edit(ExaminationSession $examinationSession): View
    {
        $this->assertCampusAllowed($examinationSession->campus_id);

        return view('admin.exam-sessions.form', [
            'session' => $examinationSession,
            'campuses' => $this->campusOptions(),
            'academicYears' => $this->academicYearOptions(),
            'terms' => AcademicTerm::where('academic_year_id', $examinationSession->academic_year_id)
                ->orderBy('starts_on')->get(['id', 'academic_year_id', 'name', 'kind']),
        ]);
    }

    public function update(ExaminationSessionRequest $request, ExaminationSession $examinationSession): RedirectResponse
    {
        $this->assertCampusAllowed($examinationSession->campus_id);
        $this->assertCampusAllowed($request->input('campus_id'));

        $examinationSession->update($request->validated());

        Audit::record('exam_session.update', $examinationSession, null, $examinationSession->only(['campus_id', 'academic_year_id', 'term_id', 'name', 'status']), $examinationSession->campus_id);

        return redirect()->route('admin.exam-sessions.show', $examinationSession)->with('status', 'Examination session updated.');
    }

    private function scopedCampuses($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id);
    }

    private function campusOptions()
    {
        return $this->scopedCampuses(request()->user())->orderBy('code')->get(['id', 'code', 'name_en']);
    }

    private function academicYearOptions()
    {
        return AcademicYear::where('institution_id', request()->user()->institution_id)
            ->orderByDesc('starts_on')->get(['id', 'name']);
    }

    private function assertCampusAllowed(string $campusId): void
    {
        $user = request()->user();
        abort_unless(
            $this->scope->canAccess($user, $campusId)
                && Campus::whereKey($campusId)->where('institution_id', $user->institution_id)->exists(),
            403
        );
    }
}
