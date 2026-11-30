<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CmsMediaRequest;
use App\Models\CmsMedia;
use App\Models\FileUpload;
use App\Models\Institution;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CmsMediaController extends Controller
{
    public function index(): View
    {
        $media = CmsMedia::with('uploader')
            ->where('visibility', 'public')
            ->latest()
            ->paginate(48);

        return view('admin.media.index', compact('media'));
    }

    public function store(CmsMediaRequest $request): RedirectResponse
    {
        $file = $request->file('file');
        $isImage = str_starts_with($file->getMimeType(), 'image/');
        $kind = $request->input('kind') ?? ($isImage ? 'image' : 'document');

        $dimensions = $isImage ? @getimagesize($file->getRealPath()) : null;

        $path = $file->store('media', 'public');

        $upload = FileUpload::create([
            'uploader_id' => Auth::id(),
            'disk' => 'public',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'checksum' => hash_file('sha256', $file->getRealPath()),
            'visibility' => FileUpload::VISIBILITY_PUBLIC,
        ]);

        $media = CmsMedia::create([
            'institution_id' => Institution::value('id'),
            'file_upload_id' => $upload->id,
            'kind' => $kind,
            'disk' => 'public',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'width' => $dimensions[0] ?? null,
            'height' => $dimensions[1] ?? null,
            'alt_en' => $request->input('alt_en'),
            'alt_bn' => $request->input('alt_bn'),
            'caption_en' => $request->input('caption_en'),
            'caption_bn' => $request->input('caption_bn'),
            'credit' => $request->input('credit'),
            'visibility' => 'public',
            'created_by' => Auth::id(),
        ]);

        Audit::record('cms_media.upload', $media, null, $media->only(['path', 'mime_type', 'size_bytes']), null);

        return redirect()->route('admin.media.index')->with('status', 'File uploaded.');
    }

    public function update(CmsMediaRequest $request, CmsMedia $media): RedirectResponse
    {
        $media->update($request->safe()->only(['alt_en', 'alt_bn', 'caption_en', 'caption_bn', 'credit']));

        return redirect()->route('admin.media.index')->with('status', 'Media updated.');
    }

    public function destroy(CmsMedia $media): RedirectResponse
    {
        if ($media->usage_count > 0) {
            return redirect()->route('admin.media.index')
                ->with('error', 'This media is used in '.$media->usage_count.' place(s) and cannot be deleted.');
        }

        Storage::disk($media->disk)->delete($media->path);
        $media->fileUpload?->delete();
        $media->delete();

        Audit::record('cms_media.delete', $media, null, null, null);

        return redirect()->route('admin.media.index')->with('status', 'Media deleted.');
    }
}
