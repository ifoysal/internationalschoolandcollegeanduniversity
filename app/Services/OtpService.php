<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserVerification;
use App\Notifications\OtpCodeNotification;
use Illuminate\Support\Facades\Hash;

class OtpService
{
    public const TTL_MINUTES = 10;

    public const CODE_LENGTH = 6;

    /**
     * Issue a fresh one-time code for the user. Any previous unconsumed
     * codes on the same channel are invalidated. Returns the plaintext
     * code — it is only ever delivered via the notification, never stored.
     */
    public function issue(User $user, ?string $channel = null): string
    {
        $channel ??= $user->otp_channel ?: 'email';

        UserVerification::query()
            ->where('user_id', $user->id)
            ->where('channel', $channel)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $code = str_pad((string) random_int(0, 10 ** self::CODE_LENGTH - 1), self::CODE_LENGTH, '0', STR_PAD_LEFT);

        UserVerification::create([
            'user_id' => $user->id,
            'channel' => $channel,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        $user->notify(new OtpCodeNotification($code, $channel));

        return $code;
    }

    public function verify(User $user, string $code, ?string $channel = null): bool
    {
        $channel ??= $user->otp_channel ?: 'email';

        $record = UserVerification::query()
            ->where('user_id', $user->id)
            ->where('channel', $channel)
            ->whereNull('consumed_at')
            ->latest()
            ->first();

        if (! $record || ! $record->isUsable() || ! Hash::check($code, $record->code_hash)) {
            return false;
        }

        $record->forceFill(['consumed_at' => now()])->save();

        return true;
    }
}
