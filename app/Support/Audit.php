<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class Audit
{
    /**
     * Append an audit log entry. Never pass secrets, passwords, OTPs,
     * or payment credentials in $old/$new.
     */
    public static function record(
        string $action,
        ?Model $subject = null,
        ?array $old = null,
        ?array $new = null,
        ?string $campusId = null,
        ?string $reason = null,
    ): AuditLog {
        return AuditLog::create([
            'actor_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'campus_id' => $campusId,
            'old_values' => $old,
            'new_values' => $new,
            'reason' => $reason,
            'request_id' => request()->headers->get('X-Request-Id') ?? (string) Str::uuid(),
            'ip' => request()->ip(),
        ]);
    }
}
