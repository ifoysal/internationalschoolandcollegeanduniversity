<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Campus;
use App\Models\User;
use App\Services\CampusScopeService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function __construct(private CampusScopeService $campusScope) {}

    public function index(Request $request): View
    {
        $logs = $this->filtered($request)->with('actor.profile')->latest('created_at')->paginate(50)->withQueryString();

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'campuses' => Campus::orderBy('name_en')->get(['id', 'name_en']),
            'actors' => User::with('profile:id,user_id,full_name_en')->orderBy('email')->limit(500)->get(['id', 'email', 'phone']),
            'actions' => AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->filtered($request)->with('actor.profile')->latest('created_at')->limit(10000)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['created_at', 'actor', 'action', 'subject', 'campus_id', 'ip', 'reason']);
            foreach ($rows as $log) {
                fputcsv($out, [
                    $log->created_at?->toDateTimeString(),
                    $log->actor?->display_name,
                    $log->action,
                    class_basename((string) $log->subject_type).'#'.$log->subject_id,
                    $log->campus_id,
                    $log->ip,
                    $log->reason,
                ]);
            }
            fclose($out);
        }, 'audit-logs-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function filtered(Request $request)
    {
        $campusIds = $this->campusScope->campusIdsFor($request->user());

        return AuditLog::query()
            ->when($campusIds !== null, fn ($q) => $q->where(fn ($w) => $w->whereIn('campus_id', $campusIds)->orWhereNull('campus_id')))
            ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', $request->input('action').'%'))
            ->when($request->filled('actor_id'), fn ($q) => $q->where('actor_id', $request->input('actor_id')))
            ->when($request->filled('campus_id'), fn ($q) => $q->where('campus_id', $request->input('campus_id')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('to')));
    }
}
