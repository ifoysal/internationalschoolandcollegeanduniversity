<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\AdmissionInquiryRequest;
use App\Http\Requests\Public\CampusVisitRequestRequest;
use App\Models\AdmissionInquiry;
use App\Models\Campus;
use App\Models\CampusVisitRequest;
use App\Models\EducationLevel;
use App\Models\Institution;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InquiryController extends Controller
{
    public function inquire(Request $request): View
    {
        return view('public.admissions.inquire', [
            'institution' => Institution::first(),
            'programs' => Program::where('status', 'active')->orderBy('name_en')->get(),
            'campuses' => Campus::where('status', 'active')->orderBy('name_en')->get(),
            'levels' => EducationLevel::orderBy('code')->get(),
            'selectedProgramId' => Program::where('slug', $request->query('program'))->value('id'),
        ]);
    }

    public function store(AdmissionInquiryRequest $request): RedirectResponse
    {
        if ($request->filled('website')) {
            return redirect()->route('public.admissions.inquire')->with('status', 'Thank you.');
        }

        AdmissionInquiry::create($request->safe()->except('website') + [
            'institution_id' => Institution::currentId(),
            'source' => 'website',
            'status' => AdmissionInquiry::STATUS_NEW,
        ]);

        return redirect()->route('public.admissions.inquire')
            ->with('status', __('site.inquiry.success'));
    }

    public function visit(Request $request): View
    {
        return view('public.admissions.visit', [
            'institution' => Institution::first(),
            'campuses' => Campus::where('status', 'active')->orderBy('name_en')->get(),
            'selectedCampusId' => Campus::where('slug', $request->query('campus'))->value('id'),
        ]);
    }

    public function visitStore(CampusVisitRequestRequest $request): RedirectResponse
    {
        if ($request->filled('website')) {
            return redirect()->route('public.admissions.visit')->with('status', 'Thank you.');
        }

        CampusVisitRequest::create($request->safe()->except('website') + [
            'institution_id' => Institution::currentId(),
            'status' => CampusVisitRequest::STATUS_NEW,
        ]);

        return redirect()->route('public.admissions.visit')
            ->with('status', __('site.inquiry.visit_success'));
    }
}
