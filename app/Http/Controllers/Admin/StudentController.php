<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GuardianLinkRequest;
use App\Http\Requests\Admin\StudentRequest;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\StudentProfile;
use App\Models\StudentStatusHistory;
use App\Services\AccountProvisioningService;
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
        $student->load([
            'profile', 'guardians', 'enrollments.program', 'enrollments.campus', 'enrollments.academicYear',
            'statusHistories.actor', 'addresses.division', 'addresses.district', 'addresses.upazila',
            'identifiers', 'previousEducation', 'medicalRecords', 'documents',
            'transfers.fromEnrollment.program', 'transfers.toCampus', 'transfers.toProgram',
        ]);

        return view('admin.students.show', [
            'student' => $student,
            'campuses' => $this->scope->applyTo(\App\Models\Campus::query(), request()->user(), request()->user()->institution_id)->orderBy('code')->get(['id', 'code', 'name_en']),
            'divisions' => \App\Models\GeoDivision::orderBy('name_en')->get(['id', 'name_en']),
            'districts' => \App\Models\GeoDistrict::orderBy('name_en')->get(['id', 'name_en', 'division_id']),
            'upazilas' => \App\Models\GeoUpazila::orderBy('name_en')->get(['id', 'name_en', 'district_id']),
        ]);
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

    public function storeAddress(\Illuminate\Http\Request $request, Student $student): RedirectResponse
    {
        $this->authorizeStudent($student);

        $data = $request->validate([
            'type' => ['required', \Illuminate\Validation\Rule::in(['present', 'permanent', 'correspondence'])],
            'division_id' => ['nullable', \Illuminate\Validation\Rule::exists('geo_divisions', 'id')],
            'district_id' => ['nullable', \Illuminate\Validation\Rule::exists('geo_districts', 'id')->where('division_id', $request->input('division_id'))],
            'upazila_id' => ['nullable', \Illuminate\Validation\Rule::exists('geo_upazilas', 'id')->where('district_id', $request->input('district_id'))],
            'line' => ['nullable', 'string', 'max:500'],
        ]);

        $student->addresses()->create($data);

        Audit::record('student.address', $student, null, ['type' => $data['type']], null);

        return back()->with('status', 'Address added.');
    }

    public function storeIdentifier(\Illuminate\Http\Request $request, Student $student): RedirectResponse
    {
        $this->authorizeStudent($student);

        $data = $request->validate([
            'type' => ['required', 'string', 'max:30'],
            'value' => ['required', 'string', 'max:120', \Illuminate\Validation\Rule::unique('student_identifiers', 'value')->where('type', $request->input('type'))],
        ]);

        $student->identifiers()->create($data);

        Audit::record('student.identifier', $student, null, ['type' => $data['type']], null);

        return back()->with('status', 'Identifier added.');
    }

    public function storePreviousEducation(\Illuminate\Http\Request $request, Student $student): RedirectResponse
    {
        $this->authorizeStudent($student);

        $data = $request->validate([
            'institution_name' => ['required', 'string', 'max:191'],
            'level' => ['nullable', 'string', 'max:60'],
            'result' => ['nullable', 'string', 'max:60'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
        ]);

        $student->previousEducation()->create($data);

        Audit::record('student.previous_education', $student, null, ['institution_name' => $data['institution_name']], null);

        return back()->with('status', 'Previous education added.');
    }

    public function storeMedicalRecord(\Illuminate\Http\Request $request, Student $student): RedirectResponse
    {
        $this->authorizeStudent($student);

        $data = $request->validate([
            'allergies' => ['nullable', 'string', 'max:500'],
            'conditions' => ['nullable', 'string', 'max:500'],
            'medications' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string'],
        ]);

        $student->medicalRecords()->create($data);

        Audit::record('student.medical_record', $student, null, null, null);

        return back()->with('status', 'Medical record added.');
    }

    public function storeTransfer(\Illuminate\Http\Request $request, Student $student): RedirectResponse
    {
        $this->authorizeStudent($student);

        $data = $request->validate([
            'from_enrollment_id' => ['required', \Illuminate\Validation\Rule::exists('student_enrollments', 'id')->where('student_id', $student->id)],
            'to_campus_id' => ['required', \Illuminate\Validation\Rule::exists('campuses', 'id')->where('institution_id', $request->user()->institution_id)],
            'to_program_id' => ['nullable', \Illuminate\Validation\Rule::exists('programs', 'id')],
        ]);

        // Target campus must be within the actor's scope.
        $user = $request->user();
        abort_unless(
            $this->scope->canAccess($user, $data['to_campus_id']),
            403
        );

        $transfer = $student->transfers()->create($data + [
            'status' => 'requested',
            'requested_by' => $user->id,
        ]);

        Audit::record('student.transfer_request', $transfer, null, $transfer->only(['from_enrollment_id', 'to_campus_id', 'to_program_id']), $data['to_campus_id']);

        return back()->with('status', 'Transfer requested.');
    }

    public function updateTransfer(\Illuminate\Http\Request $request, Student $student, \App\Models\StudentTransfer $transfer): RedirectResponse
    {
        abort_unless($transfer->student_id === $student->id, 404);
        $this->authorizeStudent($student);
        abort_unless(in_array($transfer->status, ['requested', 'pending'], true), 422, 'Transfer already decided.');

        $decision = $request->validate(['decision' => ['required', \Illuminate\Validation\Rule::in(['approved', 'rejected'])]])['decision'];

        if ($decision === 'approved') {
            $enrollment = $transfer->fromEnrollment;
            if ($enrollment) {
                \App\Models\EnrollmentStatusHistory::create([
                    'enrollment_id' => $enrollment->id,
                    'from_status' => $enrollment->status,
                    'to_status' => $enrollment->status,
                    'reason' => 'Campus/program transfer approved',
                    'actor_id' => $request->user()->id,
                    'changed_at' => now(),
                ]);
                $enrollment->update([
                    'campus_id' => $transfer->to_campus_id,
                    'program_id' => $transfer->to_program_id ?? $enrollment->program_id,
                ]);
            }
        }

        $transfer->update([
            'status' => $decision === 'approved' ? 'completed' : 'rejected',
            'approved_by' => $request->user()->id,
        ]);

        Audit::record('student.transfer_'.$decision, $transfer, null, ['status' => $transfer->status], $transfer->to_campus_id);

        return back()->with('status', 'Transfer '.$decision.'.');
    }

    public function provisionAccount(\Illuminate\Http\Request $request, Student $student): RedirectResponse
    {
        $this->authorizeStudent($student);

        $data = $request->validate([
            'user_id' => ['nullable', 'string', 'exists:users,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'password' => ['nullable', 'string', \App\Support\Settings::passwordRule($student->institution_id)],
            'full_name_en' => ['nullable', 'string', 'max:190'],
        ]);

        $result = app(AccountProvisioningService::class)->provisionStudent($student, $data);

        Audit::record('student.portal_account', $student, null, [
            'user_id' => $result['user']->id,
            'created' => $result['created'],
        ]);

        return redirect()->route('admin.students.show', $student)
            ->with('status', 'Portal account ready.')
            ->with('temp_password', $result['temp_password']);
    }

    public function provisionGuardianAccount(\Illuminate\Http\Request $request, Student $student, Guardian $guardian): RedirectResponse
    {
        $this->authorizeStudent($student);

        // The guardian must actually be linked to this student.
        abort_unless(
            $student->guardianLinks()->where('guardian_id', $guardian->id)->exists(),
            404,
        );

        $data = $request->validate([
            'user_id' => ['nullable', 'string', 'exists:users,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'password' => ['nullable', 'string', \App\Support\Settings::passwordRule($student->institution_id)],
            'full_name_en' => ['nullable', 'string', 'max:190'],
        ]);

        $result = app(AccountProvisioningService::class)
            ->provisionGuardian($guardian, $data, $student->institution_id);

        Audit::record('student.guardian_portal_account', $student, null, [
            'guardian_id' => $guardian->id,
            'user_id' => $result['user']->id,
            'created' => $result['created'],
        ]);

        return redirect()->route('admin.students.show', $student)
            ->with('status', 'Guardian portal account ready.')
            ->with('temp_password', $result['temp_password']);
    }

    public function storeDocument(\Illuminate\Http\Request $request, Student $student): RedirectResponse
    {
        $this->authorizeStudent($student);

        $data = $request->validate([
            'type' => ['required', 'string', 'max:60'],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp'],
        ]);

        $file = $request->file('file');
        $path = $file->store('student-documents/'.$student->id, 'local');

        $upload = \App\Models\FileUpload::create([
            'uploader_id' => $request->user()->id,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'checksum' => hash_file('sha256', $file->getRealPath()),
            'visibility' => \App\Models\FileUpload::VISIBILITY_PRIVATE,
        ]);

        $document = $student->documents()->create([
            'type' => $data['type'],
            'file_id' => $upload->id,
        ]);

        Audit::record('student_document.upload', $document, null, ['type' => $data['type'], 'file' => $upload->original_name], null);

        return back()->with('status', 'Document uploaded.');
    }

    public function verifyDocument(Student $student, \App\Models\StudentDocument $document): RedirectResponse
    {
        $this->authorizeStudent($student);
        abort_unless($document->student_id === $student->id, 404);

        $document->update([
            'verified_by' => request()->user()->id,
            'verified_at' => now(),
        ]);

        Audit::record('student_document.verify', $document, null, ['type' => $document->type], null);

        return back()->with('status', 'Document verified.');
    }

    public function unverifyDocument(Student $student, \App\Models\StudentDocument $document): RedirectResponse
    {
        $this->authorizeStudent($student);
        abort_unless($document->student_id === $student->id, 404);

        $document->update(['verified_by' => null, 'verified_at' => null]);

        Audit::record('student_document.unverify', $document, null, ['type' => $document->type], null);

        return back()->with('status', 'Verification removed.');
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
