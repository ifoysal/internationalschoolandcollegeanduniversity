<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BackgroundJobLog;
use App\Models\ImportBatch;
use Illuminate\View\View;

/**
 * Read-only observability for async work: file import batches and
 * scheduled/background job logs.
 */
class SystemJobsController extends Controller
{
    public function index(): View
    {
        $user = request()->user();

        return view('admin.system-jobs.index', [
            'imports' => ImportBatch::with('user.profile')
                ->when($user->institution_id, fn ($q) => $q->where(fn ($w) => $w->where('institution_id', $user->institution_id)->orWhereNull('institution_id')))
                ->latest()->limit(50)->get(),
            'jobs' => BackgroundJobLog::latest()->limit(50)->get(),
        ]);
    }
}
