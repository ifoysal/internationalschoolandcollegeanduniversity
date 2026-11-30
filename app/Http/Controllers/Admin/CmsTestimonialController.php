<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CmsTestimonialRequest;
use App\Models\CmsMedia;
use App\Models\CmsTestimonial;
use App\Models\Institution;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CmsTestimonialController extends Controller
{
    public function index(): View
    {
        $items = CmsTestimonial::with('photo')->latest()->paginate(30);

        return view('admin.testimonials.index', compact('items'));
    }

    public function create(): View
    {
        return view('admin.testimonials.form', [
            'item' => null,
            'media' => CmsMedia::where('kind', 'image')->latest()->limit(50)->get(),
        ]);
    }

    public function store(CmsTestimonialRequest $request): RedirectResponse
    {
        $item = CmsTestimonial::create($request->validated() + [
            'institution_id' => Institution::currentId(),
            'is_verified' => $request->boolean('is_verified'),
            'created_by' => Auth::id(),
        ]);

        Audit::record('cms_testimonial.create', $item, null, $item->only(['person_name', 'status']), null);

        return redirect()->route('admin.testimonials.index')->with('status', 'Testimonial created.');
    }

    public function edit(CmsTestimonial $testimonial): View
    {
        return view('admin.testimonials.form', [
            'item' => $testimonial,
            'media' => CmsMedia::where('kind', 'image')->latest()->limit(50)->get(),
        ]);
    }

    public function update(CmsTestimonialRequest $request, CmsTestimonial $testimonial): RedirectResponse
    {
        $testimonial->update($request->validated() + ['is_verified' => $request->boolean('is_verified')]);

        Audit::record('cms_testimonial.update', $testimonial, null, $testimonial->only(['person_name', 'status']), null);

        return redirect()->route('admin.testimonials.index')->with('status', 'Testimonial updated.');
    }

    public function destroy(CmsTestimonial $testimonial): RedirectResponse
    {
        $testimonial->delete();
        Audit::record('cms_testimonial.delete', $testimonial, null, null, null);

        return redirect()->route('admin.testimonials.index')->with('status', 'Testimonial deleted.');
    }
}
