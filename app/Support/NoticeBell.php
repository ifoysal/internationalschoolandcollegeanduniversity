<?php

namespace App\Support;

use App\Models\NoticeRecipient;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Unread internal-notice summary for the topbar bell. Notices are
 * institution data; recipients are per-user rows.
 */
class NoticeBell
{
    /**
     * @return array{count: int, items: Collection<int, NoticeRecipient>}
     */
    public static function forUser(User $user): array
    {
        $base = NoticeRecipient::query()
            ->join('notices', 'notices.id', '=', 'notice_recipients.notice_id')
            ->where('notice_recipients.user_id', $user->id)
            ->whereNull('notice_recipients.read_at')
            ->where('notices.status', 'published')
            ->whereNotNull('notices.published_at')
            ->where('notices.published_at', '<=', now())
            ->whereNull('notices.deleted_at');

        return [
            'count' => (clone $base)->count(),
            'items' => (clone $base)
                ->orderByDesc('notices.published_at')
                ->limit(6)
                ->get(['notice_recipients.id', 'notice_recipients.notice_id', 'notices.title', 'notices.title_bn', 'notices.published_at']),
        ];
    }
}
