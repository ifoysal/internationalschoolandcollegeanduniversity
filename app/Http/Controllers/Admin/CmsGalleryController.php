<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CmsGalleryRequest;
use App\Models\Campus;
use App\Models\CmsGallery;
use App\Models\CmsGalleryItem;
use App\Models\CmsMedia;
use App\Models\Institution;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CmsGalleryController extends Controller
{
    public function index(): View
    {
        $galleries = CmsGallery::with('campus')->withCount('items')->latest()->paginate(20);

        return view('admin.galleries.index', compact('galleries'));
    }

    public function create(): View
    {
        return view('admin.galleries.form', $this->formData(null));
    }

    public function store(CmsGalleryRequest $request): RedirectResponse
    {
        $gallery = CmsGallery::create($request->validated() + [
            'institution_id' => Institution::currentId(),
        ]);

        Audit::record('cms_gallery.create', $gallery, null, $gallery->only(['title_en']), $gallery->campus_id);

        return redirect()->route('admin.galleries.edit', $gallery)->with('status', 'Gallery created. Add photos below.');
    }

    public function edit(CmsGallery $gallery): View
    {
        return view('admin.galleries.form', $this->formData($gallery) + [
            'gallery' => $gallery->load(['items.media', 'coverImage', 'campus']),
        ]);
    }

    public function update(CmsGalleryRequest $request, CmsGallery $gallery): RedirectResponse
    {
        $gallery->update($request->validated());

        Audit::record('cms_gallery.update', $gallery, null, $gallery->only(['title_en']), $gallery->campus_id);

        return redirect()->route('admin.galleries.edit', $gallery)->with('status', 'Gallery updated.');
    }

    public function destroy(CmsGallery $gallery): RedirectResponse
    {
        $gallery->delete();
        Audit::record('cms_gallery.delete', $gallery, null, null, $gallery->campus_id);

        return redirect()->route('admin.galleries.index')->with('status', 'Gallery deleted.');
    }

    public function storeItem(Request $request, CmsGallery $gallery): RedirectResponse
    {
        $data = $request->validate([
            'media_id' => ['required', Rule::exists('cms_media', 'id')],
            'caption_en' => ['nullable', 'string', 'max:255'],
            'caption_bn' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $gallery->items()->create($data + ['sort_order' => $data['sort_order'] ?? $gallery->items()->count()]);

        return redirect()->route('admin.galleries.edit', $gallery)->with('status', 'Photo added.');
    }

    public function destroyItem(CmsGallery $gallery, CmsGalleryItem $item): RedirectResponse
    {
        abort_unless($item->gallery_id === $gallery->id, 404);
        $item->delete();

        return redirect()->route('admin.galleries.edit', $gallery)->with('status', 'Photo removed.');
    }

    private function formData(?CmsGallery $gallery): array
    {
        return [
            'gallery' => $gallery,
            'campuses' => Campus::orderBy('name_en')->get(),
            'media' => CmsMedia::where('kind', 'image')->latest()->limit(100)->get(),
        ];
    }
}
