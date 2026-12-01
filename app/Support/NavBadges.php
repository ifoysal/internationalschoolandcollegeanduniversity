<?php

namespace App\Support;

use App\Models\LeaveApplication;
use App\Models\Message;
use App\Models\MessageParticipant;
use App\Models\Refund;
use App\Models\ResultCorrection;
use App\Models\User;

/**
 * Live count badges for the admin sidebar. Each entry is keyed by the
 * nav item's route name and only computed when the user holds the
 * relevant permission — badges are cosmetic; routes still enforce.
 */
class NavBadges
{
    /**
     * @return array<string, int> route name => badge count
     */
    public static function forUser(User $user): array
    {
        $badges = [];

        if ($user->hasPermission('leave.view') || $user->hasPermission('leave.approve')) {
            $badges['admin.leave-applications.index'] = LeaveApplication::where('status', 'pending')->count();
        }

        if ($user->hasPermission('payments.refund')) {
            $badges['admin.refunds.index'] = Refund::where('status', 'requested')->count();
        }

        if ($user->hasPermission('results.approve')) {
            $badges['admin.exam-sessions.index'] = ResultCorrection::where('status', 'pending')->count();
        }

        if ($user->hasPermission('messaging.view')) {
            $badges['admin.inbox.index'] = self::unreadMessages($user);
        }

        return array_filter($badges, fn ($c) => $c > 0);
    }

    private static function unreadMessages(User $user): int
    {
        $count = 0;
        foreach (MessageParticipant::where('user_id', $user->id)->get(['message_thread_id', 'last_read_at']) as $p) {
            $q = Message::where('message_thread_id', $p->message_thread_id)
                ->where('sender_id', '!=', $user->id);
            if ($p->last_read_at) {
                $q->where('created_at', '>', $p->last_read_at);
            }
            $count += $q->count();
        }

        return $count;
    }
}
