<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemIntegration;
use App\Services\Sms\SmsFactory;
use App\Support\Audit;
use App\Support\IntegrationRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * System integrations registry: rows are synced from IntegrationRegistry
 * (config-driven). Supports activate/deactivate (enforced globally by
 * SmsFactory / PaymentFactory), JSON settings and a live test action.
 * Credentials stay env/encrypted and are never rendered here.
 */
class SystemIntegrationController extends Controller
{
    public function index(): View
    {
        IntegrationRegistry::sync();

        $integrations = SystemIntegration::orderBy('key')->get();
        $defs = IntegrationRegistry::definitions();

        $groups = $integrations->groupBy(fn ($i) => $defs[$i->key]['type'] ?? 'system');

        return view('admin.integrations.index', [
            'groups' => $groups,
            'defs' => $defs,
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
        IntegrationRegistry::forget($integration->key);
        Audit::record('system_integration.toggle', $integration, null, ['is_active' => $integration->is_active]);

        return back()->with('status', $integration->is_active ? 'Integration activated.' : 'Integration deactivated.');
    }

    /**
     * Best-effort connectivity check. SMS providers get a real balance
     * call; payment gateways have no ping API so we verify credentials
     * are present (live checks happen per-transaction).
     */
    public function test(SystemIntegration $integration): RedirectResponse
    {
        $def = IntegrationRegistry::definition($integration->key);
        abort_unless($def !== null, 404);

        $ok = false;
        $message = '';

        try {
            [$ok, $message] = match ($def['type']) {
                'sms' => $this->testSms($def),
                'payment' => $def['configured']
                    ? [true, 'Credentials configured — verified per transaction.']
                    : [false, 'No gateway credentials in environment.'],
                'mail' => $def['configured']
                    ? [true, "Mailer '{$def['provider']}' configured."]
                    : [false, 'Mail driver is "log" — no real delivery configured.'],
                'storage' => [true, "Default disk '{$def['provider']}' in use."],
                default => [false, 'Unknown integration type.'],
            };
        } catch (Throwable $e) {
            $ok = false;
            $message = Str::limit($e->getMessage(), 300);
        }

        $settings = $integration->settings ?? [];
        $settings['last_test'] = [
            'ok' => $ok,
            'message' => $message,
            'at' => now()->toIso8601String(),
        ];

        $integration->update([
            'last_tested_at' => now(),
            'settings' => $settings,
        ]);

        Audit::record('system_integration.test', $integration, null, ['ok' => $ok, 'message' => $message]);

        return back()->with($ok ? 'status' : 'error',
            ($ok ? 'Connection OK' : 'Connection failed').": {$message}");
    }

    /** @return array{0: bool, 1: string} */
    private function testSms(array $def): array
    {
        if (! $def['configured']) {
            return [false, 'Provider credentials not configured in environment.'];
        }

        $balance = SmsFactory::make($def['provider'])->balance();

        return [true, $balance !== null ? "Provider reachable — balance: {$balance}" : 'Provider reachable.'];
    }
}
