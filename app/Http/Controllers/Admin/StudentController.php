<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GuardianLinkRequest;
use App\Http\Requests\Admin\StudentRequest;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\StudentProfile;
use App\Models\StudentStatusHistory;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $user = request()->user();
        $query = Student::with('profile')
            ->where('institution_id', $user->institution_id)
            ->orderBy('student_no');

        if ($search = request('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('student_no', 'like', "%{$search}%")
                    ->orWhereHas('profile', fn ($p) => $p->where('name_en', 'like', "%{$search}%"));
            });
        }
        if ($status = request('status')) {
            $query->where('status', $status);
        }

        // Campus-scoped users only see students enrolled in their campuses.
        // Users with no campus assignments are treated as institution-wide.
        $campusIds = $this->scope->campusIdsFor($user);
        if ($campusIds !== null && $campusIds !== []) {
            $query->whereHas('enrollments', fn ($e) => $e->whereIn('campus_id', $campusIds));
        }

        $students = $query->paginate(20)->withQueryString();

        return view('admin.students.index', compact('students'));
    }

    public function create(): View
    {
        return view('admin.students.form', ['student' => null]);
    }

    public function store(StudentRequest $request): RedirectResponse
    {
        $student = DB::transaction(function () use ($request) {
            $student = Student::create($request->safe()->only(['student_no', 'status', 'admitted_on']) + [
                'institution_id' => $request->user()->institution_id,
            ]);
            StudentProfile::create($request->safe()->only([
                'name_en', 'name_bn', 'father_name', 'mother_name', 'dob',
                'gender', 'birth_reg_no', 'nid_no', 'blood_group', 'nationality',
            ]) + ['student_id' => $student->id]);
            StudentStatusHistory::create([
                'student_id' => $student->id,
                'from_status' => null,
                'to_status' => $student->status,
                'reason' => 'Record created',
                'actor_id' => $request->user()->id,
                'changed_at' => now(),
            ]);

            return $student;
        });

        Audit::record('student.create', $student, null, $student->only(['student_no', 'status']));

        return redirect()->route('admin.students.show', $student)->with('status', 'Student created.');
    }

    public function show(Student $student): View
    {
        $this->authorizeStudent($student);
        $student->load(['profile', 'guardians', 'enrollments.program', 'enrollments.campus', 'enrollments.academicYear', 'statusHistories.actor']);

        return view('admin.students.show', compact('student'));
    }

    public function edit(Student $student): View
    {
        $this->authorizeStudent($student);
        $student->load('profile');

        return view('admin.students.form', compact('student'));
    }

    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $this->authorizeStudent($student);

        DB::transaction(function () use ($request, $student) {
            $oldStatus = $student->status;
            $student->update($request->safe()->only(['student_no', 'status', 'admitted_on']));
            $student->profile?->update($request->safe()->only([
                'name_en', 'name_bn', 'father_name', 'mother_name', 'dob',
                'gender', 'birth_reg_no', 'nid_no', 'blood_group', 'nationality',
            ]));

            if ($student->status !== $oldStatus) {
                StudentStatusHistory::create([
                    'student_id' => $student->id,
                    'from_status' => $oldStatus,
                    'to_status' => $student->status,
                    'actor_id' => $request->user()->id,
                    'changed_at' => now(),
                ]);
            }
        });

        Audit::record('student.update', $student, null, $student->only(['student_no', 'status']));

        return redirect()->route('admin.students.show', $student)->with('status', 'Student updated.');
    }

    public function storeGuardian(GuardianLinkRequest $request, Student $student): RedirectResponse
    {
        $this->authorizeStudent($student);

        DB::transaction(function () use ($request, $student) {
            $attrs = [
                'name' => $request->input('guardian_name'),
                'phone' => $request->input('guardian_phone'),
                'email' => $request->input('guardian_email'),
                'occupation' => $request->input('guardian_occupation'),
            ];
            $guardian = Guardian::firstOrCreate(['phone' => $attrs['phone']], $attrs);
            if (! $guardian->wasRecentlyCreated) {
                $guardian->fill($attrs)->save();
            }

            // One active link per student+guardian.
            $existing = $student->guardianLinks()->where('guardian_id', $guardian->id)->whereNull('ends_on')->first();
            if ($existing) {
                $existing->update($request->safe()->only(['relation', 'is_primary', 'is_emergency', 'can_pay']));
            } else {
                $student->guardianLinks()->create(
                    $request->safe()->only(['relation', 'is_primary', 'is_emergency', 'can_pay']) + ['guardian_id' => $guardian->id]
                );
            }
        });

        Audit::record('student.guardian_link', $student, null, ['guardian_phone' => $request->input('guardian_phone')]);

        return redirect()->route('admin.students.show', $student)->with('status', 'Guardian linked.');
    }

    private function authorizeStudent(Student $student): void
    {
        abort_unless($student->institution_id === request()->user()->institution_id, 404);

        // Users with explicit campus scope may only touch students enrolled there.
        $user = request()->user();
        $campusIds = $this->scope->campusIdsFor($user);
        if ($campusIds !== null && $campusIds !== []) {
            $hasAccess = $student->enrollments()->whereIn('campus_id', $campusIds)->exists();
            abort_unless($hasAccess, 403);
        }
    }
}
