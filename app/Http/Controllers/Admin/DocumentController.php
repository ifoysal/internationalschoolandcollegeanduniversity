<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentTemplate;
use App\Models\Employee;
use App\Models\IssuedDocument;
use App\Models\Student;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DocumentController extends Controller
{
    public function index(): View
    {
        $user = request()->user();

        return view('admin.issued-documents.index', [
            'documents' => IssuedDocument::with(['template:id,key,name_en', 'issuer:id,name_en'])
                ->where('institution_id', $user->institution_id)
                ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
                ->when(request('type'), fn ($q, $v) => $q->where('document_type', $v))
                ->latest('issued_at')->paginate(25)->withQueryString(),
            'templates' => DocumentTemplate::where('institution_id', $user->institution_id)->where('status', 'active')->orderBy('name_en')->get(),
            'students' => Student::with('user.profile')->orderBy('student_no')->limit(500)->get(),
            'employees' => Employee::with('user.profile')->orderBy('employee_no')->limit(500)->get(),
        ]);
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:60', 'alpha_dash'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_bn' => ['nullable', 'string', 'max:160'],
            'document_type' => ['required', Rule::in(['certificate', 'transcript', 'letter', 'id_card', 'other'])],
            'body' => ['nullable', 'string', 'max:20000'],
        ]);

        $template = DocumentTemplate::create($data + [
            'institution_id' => $request->user()->institution_id,
            'status' => 'active',
        ]);

        Audit::record('document_template.create', $template, null, $template->only(['key', 'name_en']), null);

        return redirect()->route('admin.issued-documents.index')->with('status', 'Template created.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'document_template_id' => ['nullable', 'string', 'exists:document_templates,id'],
            'document_type' => ['required', Rule::in(['certificate', 'transcript', 'letter', 'id_card', 'other'])],
            'subject_type' => ['required', Rule::in(['student', 'employee'])],
            'subject_id' => ['required', 'string'],
            'issued_at' => ['nullable', 'date'],
        ]);

        $user = $request->user();
        $institutionId = $user->institution_id;

        // Subject must belong to the institution.
        if ($data['subject_type'] === 'student') {
            abort_unless(Student::whereKey($data['subject_id'])->where('institution_id', $institutionId)->exists(), 422, 'Student not found.');
        } else {
            abort_unless(Employee::whereKey($data['subject_id'])->whereHas('user', fn ($q) => $q->where('institution_id', $institutionId))->exists(), 422, 'Employee not found.');
        }

        if (! empty($data['document_template_id'])) {
            $template = DocumentTemplate::findOrFail($data['document_template_id']);
            abort_unless($template->institution_id === $institutionId, 422, 'Template mismatch.');
        }

        $document = \Illuminate\Support\Facades\DB::transaction(function () use ($data, $institutionId, $user) {
            return IssuedDocument::create([
                'institution_id' => $institutionId,
                'document_no' => $this->nextDocNo($institutionId),
                'document_template_id' => $data['document_template_id'] ?? null,
                'document_type' => $data['document_type'],
                'subject_type' => $data['subject_type'],
                'subject_id' => $data['subject_id'],
                'issued_by' => $user->id,
                'issued_at' => $data['issued_at'] ?? now(),
                'verification_token' => Str::random(48),
                'status' => 'issued',
                'payload' => $this->subjectSnapshot($data['subject_type'], $data['subject_id']),
            ]);
        });

        Audit::record('document.issue', $document, null, $document->only(['document_no', 'document_type', 'subject_type']), null);

        return redirect()->route('admin.issued-documents.index')->with('status', 'Document issued: '.$document->document_no);
    }

    public function revoke(IssuedDocument $issuedDocument): RedirectResponse
    {
        abort_unless($issuedDocument->status === 'issued', 422, 'Document already revoked.');
        $issuedDocument->update([
            'status' => 'revoked',
            'revoked_at' => now(),
            'revoked_by' => request()->user()->id,
        ]);

        Audit::record('document.revoke', $issuedDocument, ['status' => 'issued'], ['status' => 'revoked'], null);

        return redirect()->route('admin.issued-documents.index')->with('status', 'Document revoked.');
    }

    private function nextDocNo(string $institutionId): string
    {
        // document_no has a GLOBAL unique constraint — sequence across
        // all institutions to avoid cross-tenant collisions.
        $prefix = 'DOC-'.now()->format('Ym').'-';
        $last = IssuedDocument::where('document_no', 'like', $prefix.'%')
            ->orderByDesc('document_no')->lockForUpdate()->value('document_no');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    private function subjectSnapshot(string $type, string $id): array
    {
        if ($type === 'student') {
            $s = Student::with('user.profile')->find($id);

            return [
                'student_no' => $s?->student_no,
                'name' => $s?->user?->profile?->full_name_en ?? $s?->user?->name_en,
            ];
        }
        $e = Employee::with('user.profile')->find($id);

        return [
            'employee_no' => $e?->employee_no,
            'name' => $e?->user?->profile?->full_name_en ?? $e?->user?->name_en,
        ];
    }
}
