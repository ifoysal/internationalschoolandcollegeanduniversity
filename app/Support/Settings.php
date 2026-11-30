<?php

namespace App\Support;

use App\Models\InstitutionSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rules\Password;

/**
 * Typed reader for `institution_settings` key/value rows.
 *
 * Settings are written by Admin\SettingsController; read them anywhere via
 * Settings::get('finance_late_fee_percent', 5). Values are cached per
 * request and in the cache store (5 min) — call Settings::flush() after
 * bulk changes. Institution id defaults to the authenticated user's.
 */
class Settings
{
    private const TTL = 300;

    public static function get(string $key, mixed $default = null, ?string $institutionId = null): mixed
    {
        $institutionId ??= auth()->user()?->institution_id;
        if ($institutionId === null) {
            return $default;
        }

        $value = Cache::remember(
            "settings.{$institutionId}.{$key}",
            self::TTL,
            fn () => InstitutionSetting::where('institution_id', $institutionId)
                ->where('key', $key)->value('value')
        );

        return $value ?? $default;
    }

    public static function int(string $key, int $default = 0, ?string $institutionId = null): int
    {
        $value = self::get($key, null, $institutionId);

        return $value === null || $value === '' ? $default : (int) $value;
    }

    public static function bool(string $key, bool $default = false, ?string $institutionId = null): bool
    {
        $value = self::get($key, null, $institutionId);
        if ($value === null) {
            return $default;
        }

        return in_array($value, ['1', 'true', 'on', 1, true], true);
    }

    public static function string(string $key, string $default = '', ?string $institutionId = null): string
    {
        $value = self::get($key, null, $institutionId);

        return $value === null ? $default : (string) $value;
    }

    /**
     * Password rule honoring security_password_min_length and
     * security_require_strong_password for the given institution.
     */
    public static function passwordRule(?string $institutionId = null): Password
    {
        $min = self::int('security_password_min_length', 8, $institutionId);
        $rule = Password::min(max(6, $min));

        if (self::bool('security_require_strong_password', false, $institutionId)) {
            $rule->mixedCase()->numbers();
        }

        return $rule;
    }

    /** Drop cached values for one key or the whole institution. */
    public static function forget(string $key, ?string $institutionId = null): void
    {
        $institutionId ??= auth()->user()?->institution_id;
        if ($institutionId !== null) {
            Cache::forget("settings.{$institutionId}.{$key}");
        }
    }

    public static function flush(?string $institutionId = null): void
    {
        $institutionId ??= auth()->user()?->institution_id;
        if ($institutionId === null) {
            return;
        }

        foreach (InstitutionSetting::where('institution_id', $institutionId)->pluck('key') as $key) {
            Cache::forget("settings.{$institutionId}.{$key}");
        }
    }
}
