<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeDocument;
use App\Models\FileAccessLog;
use App\Models\StudentDocument;
use App\Services\CampusScopeService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileDownloadController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function studentDocument(StudentDocument $document): StreamedResponse
    {
        $document->loadMissing(['file', 'student.enrollments']);
        abort_unless($document->file, 404);
        $student = $document->student;
        abort_unless(
            $student?->institution_id === auth()->user()->institution_id,
            404
        );
        $this->assertCampusAccess($student?->enrollments->pluck('campus_id')->filter()->all() ?? []);

        return $this->download($document->file->id, $document->file->disk, $document->file->path, $document->file->original_name);
    }

    public function employeeDocument(EmployeeDocument $document): StreamedResponse
    {
        $document->loadMissing(['file', 'employee.campus']);
        abort_unless($document->file, 404);
        $employee = $document->employee;
        abort_unless(
            $employee?->campus?->institution_id === auth()->user()->institution_id,
            404
        );
        $this->assertCampusAccess([$employee?->campus_id]);

        return $this->download($document->file->id, $document->file->disk, $document->file->path, $document->file->original_name);
    }

    /**
     * Campus-scoped staff may only fetch documents for subjects in
     * campuses they can access. Subjects with no campus attribution are
     * institution-level and fall back to the route's permission gate.
     *
     * @param  array<int, ?string>  $campusIds
     */
    private function assertCampusAccess(array $campusIds): void
    {
        $user = auth()->user();
        if ($this->scope->isUnrestricted($user)) {
            return;
        }

        $allowed = collect($campusIds)->filter()->unique();
        if ($allowed->isEmpty()) {
            return;
        }

        abort_unless(
            $allowed->contains(fn ($id) => $this->scope->canAccess($user, $id)),
            403
        );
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
