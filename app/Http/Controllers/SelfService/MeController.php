<?php

namespace App\Http\Controllers\SelfService;

use App\Http\Controllers\Controller;
use App\Services\SelfServiceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MeController extends Controller
{
    public function __construct(private SelfServiceService $selfService) {}

    public function dashboard(Request $request): View
    {
        return view('self.dashboard', [
            'user' => $request->user()->loadMissing('profile'),
            'data' => $this->selfService->data($request->user()),
        ]);
    }
}
