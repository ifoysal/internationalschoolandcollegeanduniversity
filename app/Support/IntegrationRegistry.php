<?php

namespace App\Support;

use App\Models\SystemIntegration;
use Illuminate\Support\Facades\Cache;

/**
 * Registry of third-party integrations known to the platform, derived
 * from config/sms.php, config/payment.php, config/mail.php and
 * config/filesystems.php. SystemIntegration rows are kept in sync with
 * these definitions; `is_active` on a row acts as a global kill-switch
 * enforced by SmsFactory / PaymentFactory.
 */
class IntegrationRegistry
{
    /** Config keys that carry no credential material. */
    private const NON_SECRET_KEYS = [
        'driver', 'label', 'mode', 'base_url', 'sandbox_url', 'production_url',
        'callback_url', 'success_url', 'fail_url', 'cancel_url',
        'sender_id', 'http_timeout',
    ];

    /**
     * @return array<string, array{key: string, name: string, type: string, provider: string, configured: bool, is_default: bool, enabled_flag: bool}>
     */
    public static function definitions(): array
    {
        $defs = [];

        foreach ((array) config('sms.providers', []) as $key => $cfg) {
            $defs["sms.{$key}"] = [
                'key' => "sms.{$key}",
                'name' => $cfg['label'] ?? ucfirst((string) $key),
                'type' => 'sms',
                'provider' => (string) $key,
                'configured' => self::hasCredentials((array) $cfg),
                'is_default' => $key === config('sms.default'),
                'enabled_flag' => (bool) config('sms.enabled', true),
            ];
        }

        foreach ((array) config('payment.gateways', []) as $key => $cfg) {
            $defs["payments.{$key}"] = [
                'key' => "payments.{$key}",
                'name' => $cfg['label'] ?? ucfirst((string) $key),
                'type' => 'payment',
                'provider' => (string) $key,
                'configured' => self::hasCredentials((array) $cfg),
                'is_default' => $key === config('payment.default'),
                'enabled_flag' => (bool) config('payment.enabled', true),
            ];
        }

        $mailer = (string) config('mail.default', 'log');
        $defs['mail.default'] = [
            'key' => 'mail.default',
            'name' => 'Email ('.ucfirst($mailer).')',
            'type' => 'mail',
            'provider' => $mailer,
            'configured' => ! in_array($mailer, ['log', 'array'], true),
            'is_default' => true,
            'enabled_flag' => true,
        ];

        $disk = (string) config('filesystems.default', 'local');
        $defs['storage.default'] = [
            'key' => 'storage.default',
            'name' => 'File storage ('.ucfirst($disk).')',
            'type' => 'storage',
            'provider' => $disk,
            'configured' => true,
            'is_default' => true,
            'enabled_flag' => true,
        ];

        return $defs;
    }

    public static function definition(string $key): ?array
    {
        return self::definitions()[$key] ?? null;
    }

    /** Upsert registry rows for every known definition. Safe to call per request. */
    public static function sync(): void
    {
        foreach (self::definitions() as $def) {
            $row = SystemIntegration::firstOrCreate(
                ['key' => $def['key']],
                [
                    'name' => $def['name'],
                    'provider' => $def['provider'],
                    'is_active' => $def['configured'] && $def['enabled_flag'],
                ]
            );

            // Keep display fields fresh; never clobber settings/credentials.
            if (! $row->wasRecentlyCreated && ($row->name !== $def['name'] || $row->provider !== $def['provider'])) {
                $row->fill(['name' => $def['name'], 'provider' => $def['provider']])->save();
            }
        }
    }

    /**
     * Kill-switch check used by factories. Missing rows are allowed —
     * enforcement only applies once the registry has been synced.
     */
    public static function isActive(string $key): bool
    {
        $state = Cache::remember(
            "integration.{$key}.active",
            300,
            function () use ($key) {
                $value = SystemIntegration::where('key', $key)->value('is_active');

                return $value === null ? 'missing' : ($value ? '1' : '0');
            }
        );

        return $state !== '0';
    }

    public static function forget(string $key): void
    {
        Cache::forget("integration.{$key}.active");
    }

    /** Any non-empty value outside the non-secret key list counts as a credential. */
    private static function hasCredentials(array $cfg): bool
    {
        foreach ($cfg as $k => $v) {
            if (in_array($k, self::NON_SECRET_KEYS, true)) {
                continue;
            }
            if (is_scalar($v) && filled($v)) {
                return true;
            }
        }

        return false;
    }
}
