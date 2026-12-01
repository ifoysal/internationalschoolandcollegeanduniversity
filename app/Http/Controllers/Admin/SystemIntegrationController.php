<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemIntegration;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * System integrations registry (global table): activate/deactivate and
 * edit non-secret JSON settings. Credentials stay env/DB-encrypted and
 * are never rendered here.
 */
class SystemIntegrationController extends Controller
{
    public function index(): View
    {
        return view('admin.integrations.index', [
            'integrations' => SystemIntegration::orderBy('key')->get(),
        ]);
    }

    public function update(Request $request, SystemIntegration $integration): RedirectResponse
    {
        $data = $request->validate([
            'settings' => ['nullable', 'string', 'max:4000'],
        ]);

        $settings = null;
        if (filled($data['settings'] ?? null)) {
            $decoded = json_decode($data['settings'], true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                return back()->with('error', 'Settings must be valid JSON (object).');
            }
            $settings = $decoded;
        }

        $integration->update(['settings' => $settings]);
        Audit::record('system_integration.update', $integration, null, ['settings' => $settings]);

        return back()->with('status', 'Integration settings saved.');
    }

    public function toggle(SystemIntegration $integration): RedirectResponse
    {
        $integration->update(['is_active' => ! $integration->is_active]);
        Audit::record('system_integration.toggle', $integration, null, ['is_active' => $integration->is_active]);

        return back()->with('status', $integration->is_active ? 'Integration activated.' : 'Integration deactivated.');
    }
}
