<?php

namespace App\Services\Payments;

use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\Drivers\AamarpayDriver;
use App\Services\Payments\Drivers\BkashDriver;
use App\Services\Payments\Drivers\NagadDriver;
use App\Services\Payments\Drivers\RocketDriver;
use App\Services\Payments\Drivers\SslCommerzDriver;
use App\Services\Payments\Drivers\UddoktapayDriver;
use App\Services\Payments\Drivers\ZinipayDriver;
use App\Services\Payments\Exceptions\PaymentException;
use App\Support\IntegrationRegistry;
use InvalidArgumentException;

/**
 * Factory: maps a gateway key to its driver instance. Adding a new gateway
 * = one driver class + one line here + config block.
 */
class PaymentFactory
{
    /** @var array<string, class-string<PaymentGateway>> */
    private const DRIVERS = [
        'bkash' => BkashDriver::class,
        'nagad' => NagadDriver::class,
        'rocket' => RocketDriver::class,
        'sslcommerz' => SslCommerzDriver::class,
        'aamarpay' => AamarpayDriver::class,
        'zinipay' => ZinipayDriver::class,
        'uddoktapay' => UddoktapayDriver::class,
    ];

    /** @return array<int, string> */
    public static function available(): array
    {
        return array_keys(self::DRIVERS);
    }

    public static function make(string $key, ?string $institutionId = null): PaymentGateway
    {
        $class = self::DRIVERS[$key] ?? null;

        if (! $class) {
            throw new InvalidArgumentException("Unknown payment gateway '{$key}'.");
        }

        if (! IntegrationRegistry::isActive("payments.{$key}")) {
            throw new PaymentException("Payment gateway '{$key}' is disabled in System Integrations.");
        }

        $driver = app($class, ['overrides' => self::credentialOverrides($key, $institutionId)]);
        if (! $driver instanceof PaymentGateway) {
            throw new PaymentException("Driver {$class} does not implement PaymentGateway.");
        }

        return $driver;
    }

    /**
     * Credential overrides for an institution: the institution-scoped
     * payment_gateways row wins over the global row; both merge over
     * the env-based config inside the driver.
     *
     * @return array<string, mixed>
     */
    public static function credentialOverrides(string $key, ?string $institutionId): array
    {
        $global = \App\Models\PaymentGateway::whereNull('institution_id')->where('key', $key)->value('config');
        $scoped = $institutionId
            ? \App\Models\PaymentGateway::where('institution_id', $institutionId)->where('key', $key)->value('config')
            : null;

        return array_merge((array) $global, (array) $scoped);
    }

    /** Gateways that are enabled in DB (payment_gateways.is_active) AND configured. */
    public static function enabledKeys(): array
    {
        $dbEnabled = \App\Models\PaymentGateway::where('is_active', true)->pluck('key')->all();

        return array_values(array_filter(
            self::available(),
            fn (string $key) => in_array($key, $dbEnabled, true) && self::isConfigured($key)
        ));
    }

    public static function isConfigured(string $key): bool
    {
        $cfg = (array) config("payment.gateways.{$key}", []);
        $driver = $cfg['driver'] ?? $key;

        // A gateway counts as configured when its mandatory secrets exist.
        return match ($driver) {
            'bkash' => filled($cfg['app_key'] ?? null) && filled($cfg['app_secret'] ?? null),
            'nagad' => filled($cfg['merchant_id'] ?? null),
            'rocket' => filled($cfg['api_key'] ?? null),
            'sslcommerz', 'aamarpay' => filled($cfg['store_id'] ?? null),
            'zinipay' => filled($cfg['public_key'] ?? null),
            'uddoktapay' => filled($cfg['api_key'] ?? null),
            default => false,
        };
    }
}
