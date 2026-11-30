<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeDocument;
use App\Models\FileAccessLog;
use App\Models\StudentDocument;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileDownloadController extends Controller
{
    public function studentDocument(StudentDocument $document): StreamedResponse
    {
        $document->loadMissing(['file', 'student']);
        abort_unless($document->file, 404);
        abort_unless(
            $document->student?->institution_id === auth()->user()->institution_id,
            404
        );

        return $this->download($document->file->id, $document->file->disk, $document->file->path, $document->file->original_name);
    }

    public function employeeDocument(EmployeeDocument $document): StreamedResponse
    {
        $document->loadMissing(['file', 'employee.campus']);
        abort_unless($document->file, 404);
        abort_unless(
            $document->employee?->campus?->institution_id === auth()->user()->institution_id,
            404
        );

        return $this->download($document->file->id, $document->file->disk, $document->file->path, $document->file->original_name);
    }

    private function download(string $fileId, string $disk, string $path, string $name): StreamedResponse
    {
        abort_unless(Storage::disk($disk)->exists($path), 404);

        FileAccessLog::create([
            'file_upload_id' => $fileId,
            'user_id' => auth()->id(),
            'action' => 'download',
            'ip' => request()->ip(),
        ]);

        return Storage::disk($disk)->download($path, $name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
