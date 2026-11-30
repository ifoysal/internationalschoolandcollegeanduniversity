<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CmsDocumentRequest;
use App\Models\Campus;
use App\Models\CmsDocument;
use App\Models\Institution;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CmsDocumentController extends Controller
{
    public function index(): View
    {
        $documents = CmsDocument::with('campus')->latest()->paginate(30);

        return view('admin.documents.index', compact('documents'));
    }

    public function create(): View
    {
        return view('admin.documents.form', [
            'document' => null,
            'campuses' => Campus::orderBy('name_en')->get(),
        ]);
    }

    public function store(CmsDocumentRequest $request): RedirectResponse
    {
        $data = array_merge($request->validated(), $this->fileData($request));
        unset($data['file']);

        $document = CmsDocument::create($data + [
            'institution_id' => Institution::currentId(),
            'created_by' => Auth::id(),
        ]);

        Audit::record('cms_document.create', $document, null, $document->only(['title_en', 'status']), $document->campus_id);

        return redirect()->route('admin.documents.index')->with('status', 'Document created.');
    }

    public function edit(CmsDocument $document): View
    {
        return view('admin.documents.form', [
            'document' => $document,
            'campuses' => Campus::orderBy('name_en')->get(),
        ]);
    }

    public function update(CmsDocumentRequest $request, CmsDocument $document): RedirectResponse
    {
        $data = $request->validated();
        unset($data['file']);

        if ($request->hasFile('file')) {
            Storage::disk('public')->delete($document->file_path);
            $data = array_merge($data, $this->fileData($request));
        }

        $document->update($data);

        Audit::record('cms_document.update', $document, null, $document->only(['title_en', 'status']), $document->campus_id);

        return redirect()->route('admin.documents.index')->with('status', 'Document updated.');
    }

    public function destroy(CmsDocument $document): RedirectResponse
    {
        Storage::disk('public')->delete($document->file_path);
        $document->delete();

        Audit::record('cms_document.delete', $document, null, null, $document->campus_id);

        return redirect()->route('admin.documents.index')->with('status', 'Document deleted.');
    }

    private function fileData(CmsDocumentRequest $request): array
    {
        if (! $request->hasFile('file')) {
            return [];
        }

        $file = $request->file('file');
        $path = $file->store('documents', 'public');

        return [
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
        ];
    }
}
