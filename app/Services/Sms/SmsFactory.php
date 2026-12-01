<?php

namespace App\Services\Sms;

use App\Services\Sms\Contracts\SmsProvider;
use App\Services\Sms\Drivers\AlphaSmsDriver;
use App\Services\Sms\Drivers\BulkSmsBdDriver;
use App\Services\Sms\Exceptions\SmsProviderException;
use App\Support\IntegrationRegistry;
use InvalidArgumentException;

/**
 * Factory mapping provider keys to driver instances. Adding a provider =
 * one driver class + one line here + config block.
 */
class SmsFactory
{
    /** @var array<string, class-string<SmsProvider>> */
    private const DRIVERS = [
        'bulksmsbd' => BulkSmsBdDriver::class,
        'alphasms' => AlphaSmsDriver::class,
    ];

    /** @return array<int, string> */
    public static function available(): array
    {
        return array_keys(self::DRIVERS);
    }

    public static function make(?string $key = null): SmsProvider
    {
        $key ??= (string) config('sms.default', 'bulksmsbd');
        $class = self::DRIVERS[$key] ?? null;

        if (! $class) {
            throw new InvalidArgumentException("Unknown SMS provider '{$key}'.");
        }

        if (! IntegrationRegistry::isActive("sms.{$key}")) {
            throw new SmsProviderException("SMS provider '{$key}' is disabled in System Integrations.");
        }

        return app($class);
    }

    public static function isConfigured(string $key): bool
    {
        $cfg = (array) config("sms.providers.{$key}", []);

        return match ($cfg['driver'] ?? $key) {
            'bulksmsbd' => filled($cfg['api_key'] ?? null),
            'alphasms' => filled($cfg['api_key'] ?? null) && filled($cfg['app_name'] ?? null),
            default => false,
        };
    }

    public static function configuredProviders(): array
    {
        return array_values(array_filter(self::available(), fn ($k) => self::isConfigured($k)));
    }
}
