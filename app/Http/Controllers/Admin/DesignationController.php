<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DesignationRequest;
use App\Models\Designation;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DesignationController extends Controller
{
    public function index(): View
    {
        $designations = Designation::orderBy('code')->paginate(30);

        return view('admin.designations.index', compact('designations'));
    }

    public function create(): View
    {
        return view('admin.designations.form', ['designation' => null]);
    }

    public function store(DesignationRequest $request): RedirectResponse
    {
        $designation = Designation::create($request->validated());

        Audit::record('designation.create', $designation, null, $designation->only(['code', 'name_en']), null);

        return redirect()->route('admin.designations.index')->with('status', 'Designation created.');
    }

    public function edit(Designation $designation): View
    {
        return view('admin.designations.form', compact('designation'));
    }

    public function update(DesignationRequest $request, Designation $designation): RedirectResponse
    {
        $designation->update($request->validated());

        Audit::record('designation.update', $designation, null, $designation->only(['code', 'name_en', 'status']), null);

        return redirect()->route('admin.designations.index')->with('status', 'Designation updated.');
    }
}
