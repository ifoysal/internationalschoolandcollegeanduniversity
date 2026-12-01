<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Admin global search: students, users and invoices. Each section is
 * permission-gated; results link into the existing admin screens.
 */
class AdminSearchController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));
        $user = $request->user();
        $results = [];

        // Remember recent queries (session-scoped, max 6) for quick re-runs.
        $recent = $request->session()->get('admin.search.recent', []);
        if (mb_strlen($q) >= 2) {
            $recent = array_values(array_unique(array_merge([$q], $recent)));
            $recent = array_slice($recent, 0, 6);
            $request->session()->put('admin.search.recent', $recent);
        }

        if (mb_strlen($q) >= 2) {
            if ($user->hasPermission('students.view')) {
                $results['students'] = Student::query()
                    ->where(fn ($w) => $w->where('student_no', 'like', "%{$q}%")
                        ->orWhereHas('profile', fn ($p) => $p->where('name_en', 'like', "%{$q}%")->orWhere('name_bn', 'like', "%{$q}%")))
                    ->with('profile:id,student_id,name_en,name_bn')
                    ->limit(6)->get();
            }
            if ($user->hasPermission('users.view')) {
                $results['users'] = User::query()
                    ->where(fn ($w) => $w->where('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")
                        ->orWhereHas('profile', fn ($p) => $p->where('full_name_en', 'like', "%{$q}%")))
                    ->with('profile:id,user_id,full_name_en')
                    ->limit(6)->get();
            }
            if ($user->hasPermission('invoices.view')) {
                $results['invoices'] = Invoice::query()
                    ->where('invoice_no', 'like', "%{$q}%")
                    ->limit(6)->get();
            }
            if ($user->hasPermission('employees.view')) {
                $results['employees'] = Employee::query()
                    ->where(fn ($w) => $w->where('employee_no', 'like', "%{$q}%")
                        ->orWhereHas('user.profile', fn ($p) => $p->where('full_name_en', 'like', "%{$q}%")->orWhere('full_name_bn', 'like', "%{$q}%"))
                        ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")))
                    ->with(['user.profile:id,user_id,full_name_en,full_name_bn', 'designation:id,name_en,name_bn'])
                    ->limit(6)->get();
            }
            if ($user->hasPermission('campus.view')) {
                $results['campuses'] = Campus::query()
                    ->where(fn ($w) => $w->where('name_en', 'like', "%{$q}%")->orWhere('name_bn', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%"))
                    ->limit(6)->get();
            }
        }

        return view('admin.search.index', [
            'q' => $q,
            'results' => $results,
            'recent' => $recent,
            'hasAny' => $user->hasPermission('students.view') || $user->hasPermission('users.view')
                || $user->hasPermission('invoices.view') || $user->hasPermission('campus.view')
                || $user->hasPermission('employees.view'),
        ]);
    }
}
