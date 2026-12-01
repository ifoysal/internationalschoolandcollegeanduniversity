<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * RFC 6238 TOTP (HMAC-SHA1, 30-second step, 6 digits) plus base32
 * secrets and single-use recovery codes. No external dependency.
 */
class TotpService
{
    public const PERIOD = 30;

    public const DIGITS = 6;

    public const WINDOW = 1;

    private const SECRET_BYTES = 20;

    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(): string
    {
        return $this->base32Encode(random_bytes(self::SECRET_BYTES));
    }

    public function provisioningUri(User $user, string $secret): string
    {
        $issuer = config('app.name');
        $label = rawurlencode($issuer).':'.rawurlencode($user->email ?: (string) $user->phone);

        return 'otpauth://totp/'.$label.'?secret='.$secret.'&issuer='.rawurlencode($issuer);
    }

    /** Current TOTP code for a secret (mainly for tests). */
    public function code(string $secret, ?int $timestamp = null): string
    {
        return $this->codeAt($secret, $this->counter($timestamp ?? time()));
    }

    public function verify(string $secret, string $code, ?int $timestamp = null, int $window = self::WINDOW): bool
    {
        $code = preg_replace('/\s+/', '', $code);
        if (! preg_match('/^\d{'.self::DIGITS.'}$/', $code)) {
            return false;
        }

        $counter = $this->counter($timestamp ?? time());
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals($this->codeAt($secret, $counter + $i), $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, array{code: string, hash: string}> Plaintext codes are
     *                                                       returned once for display; only the hashes are persisted.
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $plain = Str::upper(Str::random(4)).'-'.Str::upper(Str::random(4));
            $codes[] = ['code' => $plain, 'hash' => Hash::make($plain)];
        }

        return $codes;
    }

    /**
     * Check a recovery code against stored hashes; returns the index to remove.
     */
    public function recoveryCodeIndex(array $storedHashes, string $code): ?int
    {
        foreach ($storedHashes as $i => $hash) {
            if (is_string($hash) && Hash::check($code, $hash)) {
                return $i;
            }
        }

        return null;
    }

    private function counter(int $timestamp): int
    {
        return intdiv($timestamp, self::PERIOD);
    }

    private function codeAt(string $secret, int $counter): string
    {
        $key = $this->base32Decode($this->normalizeSecret($secret));
        $time = pack('N*', 0, $counter);
        $hash = hash_hmac('sha1', $time, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $value = (
            ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF)
        ) % (10 ** self::DIGITS);

        return str_pad((string) $value, self::DIGITS, '0', STR_PAD_LEFT);
    }

    private function normalizeSecret(string $secret): string
    {
        return strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret) ?? '');
    }

    private function base32Encode(string $data): string
    {
        $bits = '';
        foreach (str_split($data) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    private function base32Decode(string $data): string
    {
        $data = rtrim(strtoupper($data), '=');
        $bits = '';
        foreach (str_split($data) as $char) {
            $pos = strpos(self::ALPHABET, $char);
            if ($pos === false) {
                continue;
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $out .= chr(bindec($chunk));
            }
        }

        return $out;
    }
}
